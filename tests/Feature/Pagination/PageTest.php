<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Pagination;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\Pagination\Page;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Posts of the examples: ids 1, 2, 3 and 4, the first two belong to the user 1 */
final class PageTest extends DatabaseTestCase
{
    private const array OF_USER_ONE = [['field' => 'userId', 'operator' => '=', 'value' => 1]];

    public static function pages(): array
    {
        return [
            // perPage, afterId, beforeId, filters, ids, hasPrevious, hasNext
            'first page' => [2, null, null, [], [1, 2], false, true],
            'next page, the last one is full' => [2, 2, null, [], [3, 4], true, false],
            'last page is shorter' => [3, 2, null, [], [3, 4], true, false],
            'all at once' => [100, null, null, [], [1, 2, 3, 4], false, false],
            'after the last row' => [2, 4, null, [], [], true, false],
            'filter without matches' => [
                2, null, null, [['field' => 'title', 'operator' => '=', 'value' => 'x']], [], false, false,
            ],
            'filtered first page' => [1, null, null, self::OF_USER_ONE, [1], false, true],
            'filtered last page' => [1, 1, null, self::OF_USER_ONE, [2], true, false],
            'before the last row' => [2, null, 4, [], [2, 3], true, true],
            'before the third row' => [2, null, 3, [], [1, 2], false, true],
            'before the first row' => [2, null, 1, [], [], false, true],
            'before a far id' => [2, null, 100, [], [3, 4], true, false],
            'filtered backward' => [1, null, 2, self::OF_USER_ONE, [1], false, true],
        ];
    }

    #[DataProvider('pages')]
    public function testPageAndItsMeta(
        int $perPage,
        ?int $afterId,
        ?int $beforeId,
        array $filters,
        array $ids,
        bool $hasPrevious,
        bool $hasNext,
    ): void {
        $page = $this->posts->getPage($perPage, $afterId, $beforeId, $filters);

        $this->assertSame($ids, $page->items->pluck('id'));
        $this->assertSame($perPage, $page->meta->perPage);
        $this->assertSame(count($ids), $page->meta->count);
        $this->assertSame($ids === [] ? null : $ids[0], $page->meta->firstId);
        $this->assertSame($ids === [] ? null : $ids[array_key_last($ids)], $page->meta->lastId);
        $this->assertSame($hasPrevious, $page->meta->hasPrevious);
        $this->assertSame($hasNext, $page->meta->hasNext);
    }

    public static function descendingPages(): array
    {
        return [
            // perPage, afterId, beforeId, filters, ids, hasPrevious, hasNext
            'first page' => [2, null, null, [], [4, 3], false, true],
            'after a row' => [2, 3, null, [], [2, 1], true, false],
            'after the last row' => [2, 1, null, [], [], true, false],
            'before a row' => [2, null, 2, [], [4, 3], false, true],
            'before the last row' => [2, null, 1, [], [3, 2], true, true],
            'filtered' => [1, null, null, self::OF_USER_ONE, [2], false, true],
        ];
    }

    #[DataProvider('descendingPages')]
    public function testDescendingPageAndItsMeta(
        int $perPage,
        ?int $afterId,
        ?int $beforeId,
        array $filters,
        array $ids,
        bool $hasPrevious,
        bool $hasNext,
    ): void {
        $page = $this->posts->getPage($perPage, $afterId, $beforeId, $filters, direction: 'DESC');

        $this->assertSame($ids, $page->items->pluck('id'));
        $this->assertSame($ids === [] ? null : $ids[0], $page->meta->firstId);
        $this->assertSame($hasPrevious, $page->meta->hasPrevious);
        $this->assertSame($hasNext, $page->meta->hasNext);
    }

    public function testUnknownDirectionThrows(): void
    {
        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage("Unknown sort direction: 'newest'.");

        $this->posts->getPage(direction: 'newest');
    }

    public function testPagesInARowGiveEveryRowOnce(): void
    {
        $ids = [];
        $afterId = null;

        do {
            $page = $this->posts->getPage(1, $afterId);
            $ids = [...$ids, ...$page->items->pluck('id')];
            $afterId = $page->meta->lastId;
        } while ($page->meta->hasNext);

        $this->assertSame([1, 2, 3, 4], $ids);
    }

    public function testPageBeforeComesBackToThePreviousOne(): void
    {
        $second = $this->posts->getPage(2, 2);
        $first = $this->posts->getPage(2, beforeId: $second->meta->firstId);

        $this->assertSame([1, 2], $first->items->pluck('id'));
        $this->assertFalse($first->meta->hasPrevious);
        $this->assertTrue($first->meta->hasNext);
    }

    public function testCursorMayPointToADeletedRow(): void
    {
        $this->pdo->exec('DELETE FROM posts WHERE id = 2');

        $this->assertSame([3, 4], $this->posts->getPage(2, afterId: 2)->items->pluck('id'));
        $this->assertSame([1], $this->posts->getPage(2, beforeId: 2)->items->pluck('id'));
        $this->assertTrue($this->posts->getPage(2, afterId: 3)->meta->hasPrevious);
    }

    public static function bounds(): array
    {
        return [
            // filters, minId, maxId
            'whole table' => [[], 1, 4],
            'filtered' => [self::OF_USER_ONE, 1, 2],
            'no rows' => [[['field' => 'title', 'operator' => '=', 'value' => 'x']], null, null],
        ];
    }

    #[DataProvider('bounds')]
    public function testBoundsAreTheSmallestAndTheGreatestKey(array $filters, ?int $minId, ?int $maxId): void
    {
        $page = $this->posts->getPage(2, 2, null, $filters, withBounds: true);

        $this->assertSame($minId, $page->meta->minId);
        $this->assertSame($maxId, $page->meta->maxId);
    }

    public function testDefaultPageSize(): void
    {
        for ($number = 5; $number <= 30; $number++) {
            $this->pdo->exec("INSERT INTO posts VALUES ($number, 1, 'p$number')");
        }

        $page = $this->posts->getPage();

        $this->assertCount($this->posts::PER_PAGE, $page->items);
        $this->assertTrue($page->meta->hasNext);
    }

    public function testPageIsJson(): void
    {
        $page = $this->posts->getPage(2);

        $this->assertInstanceOf(Page::class, $page);
        $this->assertSame(
            [
                'perPage' => 2,
                'count' => 2,
                'firstId' => 1,
                'lastId' => 2,
                'hasNext' => true,
                'hasPrevious' => false,
                'minId' => null,
                'maxId' => null,
            ],
            json_decode(json_encode($page), true)['meta'],
        );
        $this->assertSame([1, 2], array_column(json_decode(json_encode($page), true)['data'], 'id'));
    }

    public function testRelationsAreLoadedForThePage(): void
    {
        $page = $this->users->with('posts')->getPage(2);

        $this->assertSame(['Anna', 'Boris'], $page->items->pluck('name'));
        $this->assertSame(['first', 'second'], $page->items->first()->posts->pluck('title'));
        $this->assertTrue($page->meta->hasNext);
    }

    public static function wrongRequests(): array
    {
        return [
            'zero page size' => [0, null, null, 'The page size must be at least 1'],
            'negative page size' => [-5, null, null, 'The page size must be at least 1'],
            'both cursors' => [2, 1, 3, 'after an id or before an id, not both'],
        ];
    }

    #[DataProvider('wrongRequests')]
    public function testWrongRequestThrows(int $perPage, ?int $afterId, ?int $beforeId, string $message): void
    {
        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage($message);

        $this->posts->getPage($perPage, $afterId, $beforeId);
    }
}
