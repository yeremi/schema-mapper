<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Movie;

use Yeremi\SchemaMapper\Attributes\ApiSchema;

final readonly class Genre
{
    public function __construct(
        #[ApiSchema('name')]
        public string $name = '',
    ) {
    }
}
