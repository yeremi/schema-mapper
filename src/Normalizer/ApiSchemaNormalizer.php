<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Normalizer;

use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Throwable;
use Yeremi\SchemaMapper\Attributes\ApiSchema;
use Yeremi\SchemaMapper\Exceptions\InvalidMappingException;
use Yeremi\SchemaMapper\Exceptions\InvalidSchemaException;

class ApiSchemaNormalizer implements NormalizerInterface
{
    /**
     * @var list<SkippedItem>
     */
    private array $skippedItems = [];

    /**
     * @param bool $skipInvalidListItems When true, an item of a nested list (`isArray: true`) that can't be
     *     mapped is dropped and reported through `getSkippedItems()` instead of failing the whole object.
     *     Errors on the fields of the object passed to `normalize()` still throw, and so does an
     *     `InvalidSchemaException`, since a wrong declaration fails for every item.
     */
    public function __construct(
        private readonly bool $skipInvalidListItems = false,
    ) {
    }

    /**
     * Normalize the given data into the target class.
     *
     * @param array<string, mixed> $data The data to normalize.
     * @param string $targetClass The target class to normalize the data into.
     * @return object The normalized object.
     * @throws InvalidSchemaException When an `ApiSchema` declaration doesn't fit its property type.
     * @throws InvalidMappingException
     * @throws ReflectionException
     */
    public function normalize(array $data, string $targetClass): object
    {
        $this->skippedItems = [];

        try {
            return $this->normalizeObject($data, $targetClass, '');
        } catch (Throwable $exception) {
            // The call returned nothing, so there are no skipped items to report.
            $this->skippedItems = [];

            throw $exception;
        }
    }

    /**
     * Nested list items skipped by the last `normalize()` call, in input order.
     *
     * Always empty unless the normalizer was built with `skipInvalidListItems: true`,
     * and empty after a call that threw.
     *
     * @return list<SkippedItem>
     */
    public function getSkippedItems(): array
    {
        return $this->skippedItems;
    }

    /**
     * @param array<mixed> $data Decoded JSON object; non-string keys never match an `ApiSchema` key.
     * @param string $path Location of `$data` in the input, used to report skipped items.
     * @throws InvalidMappingException
     * @throws ReflectionException
     */
    private function normalizeObject(array $data, string $targetClass, string $path): object
    {
        /** @var class-string $targetClass */
        $reflectionClass = new ReflectionClass($targetClass);
        $object = $reflectionClass->newInstanceWithoutConstructor();
        $promotedDefaults = $this->getPromotedPropertyDefaults($reflectionClass);

        foreach ($reflectionClass->getProperties() as $property) {
            $apiSchemaAttribute = $this->getApiSchemaAttribute($property);

            if (! $apiSchemaAttribute) {
                continue;
            }
            $key = $apiSchemaAttribute->getKey();

            if (! array_key_exists($key, $data)) {
                $this->applyPromotedDefault($object, $property, $promotedDefaults);

                continue;
            }

            $value = $data[$key];
            $valuePath = $path === '' ? $key : $path . '.' . $key;
            $nestedClass = $apiSchemaAttribute->getTargetClass();

            // Handle nested objects
            if ($nestedClass && is_array($value)) {
                $this->assertNestedTargetFitsProperty($property, $nestedClass, $apiSchemaAttribute->isArray());

                // If it's an array, check if the property is a collection or an object.
                if ($apiSchemaAttribute->isArray()) {
                    $property->setValue($object, $this->normalizeList($value, $nestedClass, $property, $valuePath));
                } else {
                    // If it's a nested object instead of an array of objects.
                    $property->setValue($object, $this->normalizeObject($value, $nestedClass, $valuePath));
                }

                continue;
            }

            $this->ensureValidType($object, $property, $value, $promotedDefaults);
        }

        return $object;
    }

    /**
     * Map a list of nested objects. `null` items are skipped and the result is re-indexed.
     *
     * With `skipInvalidListItems`, an item that can't be mapped is dropped and reported instead of thrown.
     *
     * @param array<mixed> $items
     * @param string $path Location of the list in the input, used to report skipped items.
     * @return list<object>
     * @throws InvalidMappingException
     * @throws ReflectionException
     */
    private function normalizeList(array $items, string $targetClass, ReflectionProperty $property, string $path): array
    {
        $nestedObjects = [];
        foreach ($items as $index => $item) {
            if ($item === null) {
                continue;
            }

            $itemPath = sprintf('%s[%s]', $path, $index);
            // Items skipped inside this one are dropped with it, so only the outermost skip is reported.
            $skippedBefore = count($this->skippedItems);

            try {
                if (! is_array($item)) {
                    throw new InvalidMappingException(
                        sprintf(
                            "Invalid item at index %s for property '%s'. Expected array, got '%s'.",
                            $index,
                            $property->getName(),
                            gettype($item)
                        )
                    );
                }

                $nestedObjects[] = $this->normalizeObject($item, $targetClass, $itemPath);
            } catch (InvalidMappingException $exception) {
                if (! $this->skipInvalidListItems || $exception instanceof InvalidSchemaException) {
                    throw $exception;
                }

                $this->skippedItems = array_slice($this->skippedItems, 0, $skippedBefore);
                $this->skippedItems[] = new SkippedItem($itemPath, $index, $targetClass, $exception->getMessage());
            }
        }

        return $nestedObjects;
    }

    /**
     * Check that the property type can hold what the `ApiSchema` declaration maps to it,
     * before mapping, so a wrong declaration fails with its cause instead of a `TypeError`.
     *
     * @throws InvalidSchemaException
     */
    private function assertNestedTargetFitsProperty(ReflectionProperty $property, string $targetClass, bool $isList): void
    {
        $type = $property->getType();
        // An unknown target class keeps failing with the ReflectionException it always did.
        if (! class_exists($targetClass) || $this->typeAccepts($type, $targetClass, $isList, $property)) {
            return;
        }

        $name = sprintf('%s::$%s', $property->getDeclaringClass()->getName(), $property->getName());

        if ($isList) {
            throw new InvalidSchemaException(sprintf(
                "Invalid schema for property '%s': isArray maps a list of '%s', but the property type '%s' doesn't accept an array.",
                $name,
                $targetClass,
                $type
            ));
        }

        $hint = $this->typeAccepts($type, $targetClass, true, $property) ? ' Add isArray: true to map a list.' : '';

        throw new InvalidSchemaException(sprintf(
            "Invalid schema for property '%s': target class '%s' doesn't fit the property type '%s'.%s",
            $name,
            $targetClass,
            $type,
            $hint
        ));
    }

    /**
     * Whether a value of `$type` can hold a `$targetClass` object, or a list when `$isList` is true.
     */
    private function typeAccepts(?ReflectionType $type, string $targetClass, bool $isList, ReflectionProperty $property): bool
    {
        if ($type === null) {
            return true;
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $member) {
                if ($this->typeAccepts($member, $targetClass, $isList, $property)) {
                    return true;
                }
            }

            return false;
        }

        if ($type instanceof ReflectionIntersectionType) {
            foreach ($type->getTypes() as $member) {
                if (! $this->typeAccepts($member, $targetClass, $isList, $property)) {
                    return false;
                }
            }

            return true;
        }

        if (! $type instanceof ReflectionNamedType) {
            return true;
        }

        $typeName = $type->getName();
        if ($typeName === 'mixed') {
            return true;
        }

        if ($isList) {
            return $typeName === 'array' || $typeName === 'iterable';
        }

        if ($typeName === 'object') {
            return true;
        }

        if ($typeName === 'self') {
            $typeName = $property->getDeclaringClass()->getName();
        }

        return ! $type->isBuiltin() && is_a($targetClass, $typeName, true);
    }

    /**
     * Default values of promoted constructor parameters, keyed by property name.
     *
     * `newInstanceWithoutConstructor()` skips the constructor, so these defaults
     * are never applied unless the normalizer applies them itself.
     *
     * @param ReflectionClass<object> $reflectionClass
     * @return array<string, mixed>
     * @throws ReflectionException
     */
    private function getPromotedPropertyDefaults(ReflectionClass $reflectionClass): array
    {
        $defaults = [];
        foreach ($reflectionClass->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->isPromoted() && $parameter->isDefaultValueAvailable()) {
                $defaults[$parameter->getName()] = $parameter->getDefaultValue();
            }
        }

        return $defaults;
    }

    /**
     * Assign the declared default of a promoted property, if it has one and is still uninitialised.
     *
     * @param array<string, mixed> $promotedDefaults
     */
    private function applyPromotedDefault(object $object, ReflectionProperty $property, array $promotedDefaults): void
    {
        $name = $property->getName();
        if (! array_key_exists($name, $promotedDefaults) || $property->isInitialized($object)) {
            return;
        }

        $property->setValue($object, $promotedDefaults[$name]);
    }

    private function getApiSchemaAttribute(ReflectionProperty $property): ?ApiSchema
    {
        $attributes = $property->getAttributes(ApiSchema::class);

        return $attributes ? $attributes[0]->newInstance() : null;
    }

    /**
     * @param array<string, mixed> $promotedDefaults
     */
    private function ensureValidType(object $object, ReflectionProperty $property, mixed $value, array $promotedDefaults): void
    {
        $type = $property->getType();
        if (! $type) {
            return;
        }

        if (! $type instanceof ReflectionNamedType) {
            throw new InvalidMappingException(
                sprintf(
                    "Unsupported type for property '%s'. Expected named type, got '%s'.",
                    $property->getName(),
                    $type::class
                )
            );
        }

        $typeName = $type->getName();
        $isNullable = $type->allowsNull();

        // Handle null values for nullable properties
        if ($value === null) {
            if (! $isNullable) {
                $this->applyPromotedDefault($object, $property, $promotedDefaults);

                return;
            }

            // Assign the default value of the property, based on its type
            $defaultValue = $this->getDefaultValueForType($typeName);
            $property->setValue($object, $defaultValue);

            return;
        }

        // JSON doesn't tell 20 from 20.0: widen int to float, as PHP does without strict types.
        if ($typeName === 'float' && is_int($value)) {
            $value = (float) $value;
        }

        // For non-null values, check the type
        $valid = match($typeName) {
            'int' => is_int($value),
            'string' => is_string($value),
            'float' => is_float($value),
            'bool' => is_bool($value),
            'array' => is_array($value),
            default => $value instanceof $typeName
        };

        if (! $valid) {
            throw new InvalidMappingException(
                sprintf(
                    "Invalid type for parameter '%s'. Expected '%s', got '%s'.",
                    $property->getName(),
                    $typeName,
                    gettype($value)
                )
            );
        }

        $property->setValue($object, $value);
    }

    private function getDefaultValueForType(string $typeName): mixed
    {
        return match($typeName) {
            'int' => 0,
            'string' => '',
            'float' => 0.0,
            'bool' => false,
            'array' => [],
            default => null,
        };
    }
}
