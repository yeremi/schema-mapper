<?php

declare(strict_types=1);

namespace Yeremi\SchemaMapper\Tests\Normalizer;

use PHPUnit\Framework\TestCase;
use Yeremi\SchemaMapper\Exceptions\InvalidMappingException;
use Yeremi\SchemaMapper\Normalizer\ApiSchemaNormalizer;
use Yeremi\SchemaMapper\Normalizer\SkippedItem;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Genre;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\Movie;
use Yeremi\SchemaMapper\Tests\Fixtures\Movie\MovieList;

class SkipInvalidListItemsTest extends TestCase
{
    public function testDefaultModeThrowsOnNonArrayItem(): void
    {
        $normalizer = new ApiSchemaNormalizer();

        $this->expectException(InvalidMappingException::class);
        $this->expectExceptionMessage("Invalid item at index 1 for property 'items'. Expected array, got 'string'.");

        $this->normalize($normalizer, '{"count": 3, "items": [{"id": "1"}, "oops", {"id": "3"}]}');
    }

    public function testDefaultModeThrowsOnWrongTypedItemField(): void
    {
        $normalizer = new ApiSchemaNormalizer();

        $this->expectException(InvalidMappingException::class);
        $this->expectExceptionMessage("Invalid type for parameter 'rating'. Expected 'float', got 'string'.");

        $this->normalize($normalizer, '{"count": 3, "items": [{"id": "1"}, {"id": "2", "rating": "high"}, {"id": "3"}]}');
    }

    public function testDefaultModeReportsNoSkippedItems(): void
    {
        $normalizer = new ApiSchemaNormalizer();
        $this->normalize($normalizer, '{"items": [{"id": "1"}]}');

        $this->assertSame([], $normalizer->getSkippedItems());
    }

    public function testNonArrayItemIsSkippedAndReported(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
        $list = $this->normalize($normalizer, '{"count": 3, "items": [{"id": "1"}, "oops", {"id": "3"}]}');

        $this->assertSame(['1', '3'], $this->movieIds($list));
        $this->assertSame(3, $list->count);
        $this->assertSkipped(
            [['items[1]', 1, Movie::class, "Invalid item at index 1 for property 'items'. Expected array, got 'string'."]],
            $normalizer->getSkippedItems()
        );
    }

    public function testItemWithWrongTypedFieldIsSkippedAndReported(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
        $list = $this->normalize($normalizer, '{"count": 3, "items": [{"id": "1"}, {"id": "2", "rating": "high"}, {"id": "3"}]}');

        $this->assertSame(['1', '3'], $this->movieIds($list));
        $this->assertSkipped(
            [['items[1]', 1, Movie::class, "Invalid type for parameter 'rating'. Expected 'float', got 'string'."]],
            $normalizer->getSkippedItems()
        );
    }

    public function testInvalidItemAtDepthTwoOnlyDropsThatItem(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
        $list = $this->normalize(
            $normalizer,
            '{"items": [{"id": "1", "genres": [{"name": "Drama"}, {"name": 7}, {"name": "Comedy"}]}, {"id": "2"}]}'
        );

        $this->assertSame(['1', '2'], $this->movieIds($list));
        $this->assertSame(
            ['Drama', 'Comedy'],
            array_map(static fn (Genre $genre): string => $genre->name, $list->items[0]->genres)
        );
        $this->assertSkipped(
            [['items[0].genres[1]', 1, Genre::class, "Invalid type for parameter 'name'. Expected 'string', got 'integer'."]],
            $normalizer->getSkippedItems()
        );
    }

    public function testSkippedItemsInsideADroppedItemAreNotReportedTwice(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
        $list = $this->normalize(
            $normalizer,
            '{"items": [{"id": "1", "genres": [{"name": 7}], "rating": "high"}, {"id": "2"}]}'
        );

        $this->assertSame(['2'], $this->movieIds($list));
        $this->assertSkipped(
            [['items[0]', 0, Movie::class, "Invalid type for parameter 'rating'. Expected 'float', got 'string'."]],
            $normalizer->getSkippedItems()
        );
    }

    public function testNullItemsAreSkippedWithoutBeingReported(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);
        $list = $this->normalize($normalizer, '{"items": [null, {"id": "1"}, null]}');

        $this->assertSame(['1'], $this->movieIds($list));
        $this->assertSame([], $normalizer->getSkippedItems());
    }

    public function testErrorOnParentFieldStillThrows(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);

        $this->expectException(InvalidMappingException::class);
        $this->expectExceptionMessage("Invalid type for parameter 'count'. Expected 'int', got 'string'.");

        $this->normalize($normalizer, '{"count": "three", "items": [{"id": "1"}]}');
    }

    public function testSkippedItemsAreResetOnEachCall(): void
    {
        $normalizer = new ApiSchemaNormalizer(skipInvalidListItems: true);

        $this->normalize($normalizer, '{"items": ["oops"]}');
        $this->assertCount(1, $normalizer->getSkippedItems());

        $this->normalize($normalizer, '{"items": [{"id": "1"}]}');
        $this->assertSame([], $normalizer->getSkippedItems());
    }

    private function normalize(ApiSchemaNormalizer $normalizer, string $json): MovieList
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);

        /** @var array<string, mixed> $data */
        $list = $normalizer->normalize($data, MovieList::class);
        $this->assertInstanceOf(MovieList::class, $list);

        return $list;
    }

    /**
     * @return list<string>
     */
    private function movieIds(MovieList $list): array
    {
        return array_values(array_map(static fn (Movie $movie): string => $movie->id, $list->items));
    }

    /**
     * @param list<array{string, int|string, string, string}> $expected path, index, target class, reason
     * @param list<SkippedItem> $actual
     */
    private function assertSkipped(array $expected, array $actual): void
    {
        $this->assertSame(
            $expected,
            array_map(
                static fn (SkippedItem $item): array => [$item->getPath(), $item->getIndex(), $item->getTargetClass(), $item->getReason()],
                $actual
            )
        );
    }
}
