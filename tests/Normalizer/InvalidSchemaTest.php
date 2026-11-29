<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Normalizer;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yeremi\SchemaMapper\Exceptions\InvalidMappingException;
use Yeremi\SchemaMapper\Exceptions\InvalidSchemaException;
use Yeremi\SchemaMapper\Normalizer\ApiSchemaNormalizer;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Genre;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\MovieList;
use Yeremi\SchemaMapper\Tests\Fixtures\Schema\CompatibleTargets;
use Yeremi\SchemaMapper\Tests\Fixtures\Schema\MovieDeclaredAsList;
use Yeremi\SchemaMapper\Tests\Fixtures\Schema\Theater;
use Yeremi\SchemaMapper\Tests\Fixtures\Schema\TheaterList;
use Yeremi\SchemaMapper\Tests\Fixtures\Schema\WrongTargetClass;

class InvalidSchemaTest extends TestCase
{
    /**
     * @return iterable<string, array{bool}>
     */
    public static function modes(): iterable
    {
        yield 'default mode' => [false];
        yield 'skip mode' => [true];
    }

    #[DataProvider('modes')]
    public function testClassTargetOnArrayPropertyWithoutIsArrayThrows(bool $skip): void
    {
        $this->expectException(InvalidSchemaException::class);
        $this->expectExceptionMessage(sprintf(
            "Invalid schema for property '%s::\$movies': target class '%s' doesn't fit the property type 'array'. Add isArray: true to map a list.",
            Theater::class,
            Movie::class
        ));

        $this->normalize(new ApiSchemaNormalizer($skip), '{"movies": [{"id": "1"}]}', Theater::class);
    }

    #[DataProvider('modes')]
    public function testIsArrayOnObjectPropertyThrows(bool $skip): void
    {
        $this->expectException(InvalidSchemaException::class);
        $this->expectExceptionMessage(sprintf(
            "Invalid schema for property '%s::\$movie': isArray maps a list of '%s', but the property type '?%s' doesn't accept an array.",
            MovieDeclaredAsList::class,
            Movie::class,
            Movie::class
        ));

        $this->normalize(new ApiSchemaNormalizer($skip), '{"movie": {"id": "1"}}', MovieDeclaredAsList::class);
    }

    public function testTargetClassThatDoesNotFitPropertyTypeThrows(): void
    {
        $this->expectException(InvalidSchemaException::class);
        $this->expectExceptionMessage(sprintf(
            "Invalid schema for property '%s::\$movie': target class '%s' doesn't fit the property type '?%s'.",
            WrongTargetClass::class,
            Genre::class,
            Movie::class
        ));

        $this->normalize(new ApiSchemaNormalizer(), '{"movie": {"name": "Drama"}}', WrongTargetClass::class);
    }

    public function testSchemaErrorIsAnInvalidMappingException(): void
    {
        $this->expectException(InvalidMappingException::class);

        $this->normalize(new ApiSchemaNormalizer(), '{"movies": [{"id": "1"}]}', Theater::class);
    }

    public function testSchemaErrorInsideListItemIsNotSkippedInSkipMode(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);

        try {
            $this->normalize($normalizer, '{"theaters": [{"name": "A", "movies": [{"id": "1"}]}]}', TheaterList::class);
            $this->fail('Expected an InvalidSchemaException.');
        } catch (InvalidSchemaException $exception) {
            $this->assertStringContainsString(Theater::class . '::$movies', $exception->getMessage());
        }

        $this->assertSame([], $normalizer->getSkippedItems());
    }

    public function testSchemaIsOnlyCheckedWhenTheKeyHasAValue(): void
    {
        $theater = $this->normalize(new ApiSchemaNormalizer(), '{"name": "A"}', Theater::class);

        $this->assertInstanceOf(Theater::class, $theater);
        $this->assertSame('A', $theater->name);
        $this->assertSame([], $theater->movies);
    }

    public function testSkippedItemsAreClearedWhenTheCallThrows(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);

        try {
            $this->normalize($normalizer, '{"items": ["oops", {"id": "1"}], "count": "three"}', MovieList::class);
            $this->fail('Expected an InvalidMappingException.');
        } catch (InvalidMappingException $exception) {
            $this->assertStringContainsString("'count'", $exception->getMessage());
        }

        $this->assertSame([], $normalizer->getSkippedItems());
    }

    public function testWiderPropertyTypesAcceptTheTargetClass(): void
    {
        $targets = $this->normalize(
            new ApiSchemaNormalizer(),
            '{"object": {"name": "A"}, "mixed": {"name": "B"}, "union": {"name": "C"}, "iterable": [{"name": "D"}]}',
            CompatibleTargets::class
        );

        $this->assertInstanceOf(CompatibleTargets::class, $targets);
        $this->assertInstanceOf(Genre::class, $targets->object);
        $this->assertInstanceOf(Genre::class, $targets->mixed);
        $this->assertInstanceOf(Genre::class, $targets->union);
        $this->assertIsArray($targets->iterableGenres);
        $this->assertCount(1, $targets->iterableGenres);
        $this->assertContainsOnlyInstancesOf(Genre::class, $targets->iterableGenres);
    }

    /**
     * @param class-string $targetClass
     */
    private function normalize(ApiSchemaNormalizer $normalizer, string $json, string $targetClass): object
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);

        /** @var array<string, mixed> $data */
        return $normalizer->normalize($data, $targetClass);
    }
}
