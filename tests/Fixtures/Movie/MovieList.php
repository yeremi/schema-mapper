<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Movie;

use Yeremi\SchemaMapper\Attributes\ApiSchema;

final readonly class MovieList
{
    /**
     * @param Movie[] $items
     */
    public function __construct(
        #[ApiSchema('items', Movie::class, isArray: true)]
        public array $items = [],
        #[ApiSchema('count')]
        public int $count = 0,
    ) {
    }
}
