<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Schema;

use Yeremi\SchemaMapper\Attributes\ApiSchema;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Genre;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;

/**
 * Wrong on purpose: the target class doesn't fit the property type.
 */
final readonly class WrongTargetClass
{
    public function __construct(
        #[ApiSchema('movie', Genre::class)]
        public ?Movie $movie = null,
    ) {
    }
}
