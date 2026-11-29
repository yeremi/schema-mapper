<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Schema;

use Yeremi\SchemaMapper\Attributes\ApiSchema;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;

/**
 * Wrong on purpose: a list of movies declared without isArray.
 */
final readonly class Theater
{
    /**
     * @param Movie[] $movies
     */
    public function __construct(
        #[ApiSchema('name')]
        public string $name = '',
        #[ApiSchema('movies', Movie::class)]
        public array $movies = [],
    ) {
    }
}
