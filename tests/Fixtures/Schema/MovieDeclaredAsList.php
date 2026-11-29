<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Schema;

use Yeremi\SchemaMapper\Attributes\ApiSchema;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;

/**
 * Wrong on purpose: isArray on a property that holds one movie.
 */
final readonly class MovieDeclaredAsList
{
    public function __construct(
        #[ApiSchema('movie', Movie::class, isArray: true)]
        public ?Movie $movie = null,
    ) {
    }
}
