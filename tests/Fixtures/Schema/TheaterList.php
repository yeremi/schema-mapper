<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Fixtures\Schema;

use Yeremi\SchemaMapper\Attributes\ApiSchema;

final readonly class TheaterList
{
    /**
     * @param Theater[] $theaters
     */
    public function __construct(
        #[ApiSchema('theaters', Theater::class, isArray: true)]
        public array $theaters = [],
    ) {
    }
}
