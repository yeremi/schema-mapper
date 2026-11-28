<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Normalizer;

/**
 * A nested list item that `ApiSchemaNormalizer` dropped because it could not be mapped.
 *
 * Only reported when the normalizer runs with `skipInvalidListItems: true`.
 */
final readonly class SkippedItem
{
    /**
     * @param string $path Location of the item in the input data, built from API keys, e.g. `items[1]` or `items[0].genres[2]`.
     * @param int|string $index Key of the item in its list.
     * @param string $targetClass Class the item should have been mapped to.
     * @param string $reason Message of the mapping error that caused the skip.
     */
    public function __construct(
        private string $path,
        private int|string $index,
        private string $targetClass,
        private string $reason,
    ) {
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getIndex(): int|string
    {
        return $this->index;
    }

    public function getTargetClass(): string
    {
        return $this->targetClass;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}
