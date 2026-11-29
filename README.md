# Schema Mapper

A PHP library for mapping external API data to PHP objects using PHP 8 attributes. This library helps you easily transform API responses into strongly-typed PHP objects with minimal boilerplate code.

---

## Index

1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Basic Usage](#basic-usage)
4. [Features](#features)
5. [Error Handling](#error-handling)
6. [Examples](#examples)
7. [License](#license)
8. [Support](#support)

---

## Requirements

- PHP 8.2+

## Installation

Install the package via Composer:

```bash
composer require yeremi/schema-mapper
```

## Basic Usage

1. Define your data class with attributes:

```php
use Yeremi\SchemaMapper\Attributes\ApiSchema;

class User
{
    #[ApiSchema(key: 'first_name')]
    private string $firstName;

    #[ApiSchema(key: 'last_name')]
    private string $lastName;

    #[ApiSchema(key: 'email')]
    private string $email;

    // Getters
    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}
```

2. Use the normalizer to map your data:

```php
use Yeremi\SchemaMapper\Normalizer\NormalizerInterface;

class MyUseCase {
    public function __construct(
        NormalizerInterface $normalizer
    ) {}
    
    public function fetchSomeData(){
        $response = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com'
        ];

        $user = $this->normalizer->normalize($response, User::class);
        echo $user->getFirstName(); // Outputs: John
    }
}
```

---

## Features

- Map API responses to PHP objects using attributes
- Support for nested objects
- Type validation
- Nullable properties support
- Optional skipping of invalid nested list items, with a report of what was skipped
- Dependency injection ready with interfaces

## Error Handling

The library throws specific exceptions:

- `InvalidMappingException`: When a value doesn't match the property type, or a list item isn't an object
- `InvalidSchemaException` (extends `InvalidMappingException`): When an `ApiSchema` declaration doesn't fit its property type, e.g. a target class on an `array` property without `isArray: true`. It points to a bug in the target classes and is checked, before mapping, whenever the key has a value
- `ReflectionException`: When there are issues with class reflection

### Skipping invalid items in nested lists

By default, one invalid item in a nested list (`isArray: true`) makes the whole `normalize()` call throw. To keep the valid items instead, build the normalizer with `skipInvalidListItems: true`. Each dropped item is reported by `getSkippedItems()`, which is reset on every `normalize()` call:

```php
$normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
$list = $normalizer->normalize($response, MovieList::class);

foreach ($normalizer->getSkippedItems() as $skipped) {
    // e.g. "items[1]: Invalid type for parameter 'rating'. Expected 'float', got 'string'."
    $logger->warning($skipped->getPath() . ': ' . $skipped->getReason());
}
```

- An invalid item at any depth drops only that item (`items[0].genres[2]` drops one genre, not the movie).
- Errors on the fields of the object passed to `normalize()` still throw.
- `InvalidSchemaException` is never skipped: a wrong declaration would drop every item.
- After a call that throws, `getSkippedItems()` is empty.
- `null` items are skipped in both modes and are not reported.

## Examples

For more examples and advanced use cases, refer to the [examples directory](./docs/examples) in the documentation.

## License

This project is open source and licensed under the MIT License - see the LICENSE file for details.

## Support

If you encounter any problems or have any questions, please [open an issue](https://github.com/yeremi/schema-mapper/issues).
