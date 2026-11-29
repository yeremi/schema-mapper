<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Schema;

use Yeremi\SchemaMapper\Attributes\ApiSchema;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Genre;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;

/**
 * Valid declarations whose property type is wider than the target class.
 */
final readonly class CompatibleTargets
{
    /**
     * @param iterable<Genre> $iterableGenres
     */
    public function __construct(
        #[ApiSchema('object', Genre::class)]
        public ?object $object = null,
        #[ApiSchema('mixed', Genre::class)]
        public mixed $mixed = null,
        #[ApiSchema('union', Genre::class)]
        public Movie|Genre|null $union = null,
        #[ApiSchema('iterable', Genre::class, isArray: true)]
        public iterable $iterableGenres = [],
    ) {
    }
}
