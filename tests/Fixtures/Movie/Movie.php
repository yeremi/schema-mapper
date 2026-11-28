<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Movie;

use Yeremi\SchemaMapper\Attributes\ApiSchema;

final readonly class Movie
{
    /**
     * @param Genre[] $genres
     */
    public function __construct(
        #[ApiSchema('id')]
        public string $id = '',
        #[ApiSchema('rating')]
        public float $rating = 0.0,
        #[ApiSchema('genres', Genre::class, isArray: true)]
        public array $genres = [],
    ) {
    }
}
