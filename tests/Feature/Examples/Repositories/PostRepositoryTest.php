<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Every example method is checked with several inputs: the fixture is described in DatabaseTestCase */
final class PostRepositoryTest extends DatabaseTestCase
{
    private function normalized(mixed $result): mixed
    {
        return $result instanceof Collection ? $result->pluck('id') : $result;
    }

    public static function readingMethods(): array
    {
        return [
            'getByUser' => ['getByUser', [1], [1, 2]],
            'getByUser, one post' => ['getByUser', [2], [3]],
            'getByUser, no posts' => ['getByUser', [3], []],
            'getByUser, unknown user' => ['getByUser', [99], []],
            'getByUserWithAuthor' => ['getByUserWithAuthor', [1], [1, 2]],
            'getByUsers' => ['getByUsers', [[1, 2]], [1, 2, 3]],
            'getByUsers, one' => ['getByUsers', [[2]], [3]],
            'getByUsers, unknown' => ['getByUsers', [[99]], []],
            'getByUsers, empty list' => ['getByUsers', [[]], []],
            'latest' => ['latest', [], [4, 3, 2, 1]],
            'latest, two' => ['latest', [2], [4, 3]],
            'latest, one' => ['latest', [1], [4]],
            'latest, more than exist' => ['latest', [50], [4, 3, 2, 1]],
            'getBetweenIds' => ['getBetweenIds', [2, 3], [2, 3]],
            'getBetweenIds, the borders are included' => ['getBetweenIds', [1, 1], [1]],
            'getBetweenIds, reversed range' => ['getBetweenIds', [3, 2], []],
            'getBetweenIds, outside' => ['getBetweenIds', [5, 9], []],
            'getNotByUser' => ['getNotByUser', [1], [3, 4]],
            'getNotByUser, other user' => ['getNotByUser', [2], [1, 2, 4]],
            'getNotByUser, nobody' => ['getNotByUser', [99], [1, 2, 3, 4]],
            'countByUser' => ['countByUser', [1], 2],
            'countByUser, one' => ['countByUser', [2], 1],
            'countByUser, none' => ['countByUser', [3], 0],
            'countByUser, orphan user' => ['countByUser', [9], 1],
            'countByEveryUser' => ['countByEveryUser', [], [
                ['userId' => 1, 'total' => 2],
                ['userId' => 2, 'total' => 1],
                ['userId' => 9, 'total' => 1],
            ]],
        ];
    }

    #[DataProvider('readingMethods')]
    public function testReadingMethods(string $method, array $arguments, mixed $expected): void
    {
        $this->assertSame($expected, $this->normalized($this->posts->{$method}(...$arguments)));
    }

    public function testAuthorsAreLoadedInsideAMethod(): void
    {
        $posts = $this->posts->getByUserWithAuthor(2);

        $this->assertSame(['Boris'], array_map(fn($post) => $post->author->name, $posts->all()));
    }

    public static function writingMethods(): array
    {
        return [
            'updateTitle' => ['updateTitle', [1, 'changed'], 1, ['changed', 'second', 'third', 'orphan']],
            'updateTitle, unknown id' => ['updateTitle', [99, 'changed'], 0, ['first', 'second', 'third', 'orphan']],
            'updateTitle, quote' => ['updateTitle', [4, "it's"], 1, ['first', 'second', 'third', "it's"]],
            'deleteByUser' => ['deleteByUser', [1], 2, ['third', 'orphan']],
            'deleteByUser, one post' => ['deleteByUser', [2], 1, ['first', 'second', 'orphan']],
            'deleteByUser, no posts' => ['deleteByUser', [3], 0, ['first', 'second', 'third', 'orphan']],
        ];
    }

    #[DataProvider('writingMethods')]
    public function testWritingMethodsReturnAffectedRowsAndChangeTheTable(
        string $method,
        array $arguments,
        int $affected,
        array $titlesAfter,
    ): void {
        $this->assertSame($affected, $this->posts->{$method}(...$arguments));
        $this->assertSame($titlesAfter, $this->posts->getAllModels()->pluck('title'));
    }
}
