<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Every example method is checked with several inputs: the fixture is described in DatabaseTestCase */
final class UserRepositoryTest extends DatabaseTestCase
{
    /** Models become names, so the expected values stay short */
    private function normalized(mixed $result): mixed
    {
        return match (true) {
            $result instanceof Collection => $result->pluck('name'),
            is_object($result) => $result->name,
            default => $result,
        };
    }

    public static function readingMethods(): array
    {
        return [
            'findByName' => ['findByName', ['Anna'], 'Anna'],
            'findByName, other case' => ['findByName', ['Boris'], 'Boris'],
            'findByName, nobody' => ['findByName', ['Nobody'], null],
            'findByName, empty' => ['findByName', [''], null],
            'findByName, quote' => ['findByName', ["Anna' OR '1'='1"], null],
            'existsByName' => ['existsByName', ['Anna'], true],
            'existsByName, nobody' => ['existsByName', ['Nobody'], false],
            'existsByName, quote' => ['existsByName', ["x' OR '1'='1"], false],
            'getByNames' => ['getByNames', [['Anna', 'Clara']], ['Anna', 'Clara']],
            'getByNames, order of ids' => ['getByNames', [['Clara', 'Anna']], ['Anna', 'Clara']],
            'getByNames, one unknown' => ['getByNames', [['Anna', 'Zed']], ['Anna']],
            'getByNames, all unknown' => ['getByNames', [['Zed']], []],
            'getByNames, empty list' => ['getByNames', [[]], []],
            'findByNameOrId, both' => ['findByNameOrId', ['Anna', 3], ['Anna', 'Clara']],
            'findByNameOrId, same model' => ['findByNameOrId', ['Boris', 2], ['Boris']],
            'findByNameOrId, only name' => ['findByNameOrId', ['Anna', 99], ['Anna']],
            'findByNameOrId, only id' => ['findByNameOrId', ['Zed', 2], ['Boris']],
            'findByNameOrId, none' => ['findByNameOrId', ['Zed', 99], []],
            'searchByName' => ['searchByName', ['a'], ['Anna', 'Clara']],
            'searchByName, part' => ['searchByName', ['nn'], ['Anna']],
            'searchByName, ordered' => ['searchByName', ['r'], ['Boris', 'Clara']],
            'searchByName, limit' => ['searchByName', ['a', 1], ['Anna']],
            'searchByName, nothing' => ['searchByName', ['zzz'], []],
            'searchByName, wildcard is a value' => ['searchByName', ["a' OR 1=1 --"], []],
            'getWithoutPosts' => ['getWithoutPosts', [], ['Clara']],
            'getAuthorsOfPost' => ['getAuthorsOfPost', ['first'], ['Anna']],
            'getAuthorsOfPost, other user' => ['getAuthorsOfPost', ['third'], ['Boris']],
            'getAuthorsOfPost, orphan post' => ['getAuthorsOfPost', ['orphan'], []],
            'getAuthorsOfPost, unknown title' => ['getAuthorsOfPost', ['none'], []],
        ];
    }

    #[DataProvider('readingMethods')]
    public function testReadingMethods(string $method, array $arguments, mixed $expected): void
    {
        $this->assertSame($expected, $this->normalized($this->users->{$method}(...$arguments)));
    }

    public static function selectedFields(): array
    {
        return [
            'all fields' => ['a', '*', '[{"id":1,"name":"Anna"},{"id":3,"name":"Clara"}]'],
            'id and name' => ['a', ['id', 'name'], '[{"id":1,"name":"Anna"},{"id":3,"name":"Clara"}]'],
            'one field' => ['a', ['name'], '[{"name":"Anna"},{"name":"Clara"}]'],
            'alias' => ['a', ['id', 'name AS title'], '[{"id":1,"title":"Anna"},{"id":3,"title":"Clara"}]'],
            'raw list' => ['nn', 'id, UPPER(name) AS shout', '[{"id":1,"shout":"ANNA"}]'],
            'nothing found' => ['zzz', ['id'], '[]'],
        ];
    }

    #[DataProvider('selectedFields')]
    public function testSearchReturnsOnlyTheRequestedFields(string $part, array|string $fields, string $json): void
    {
        $this->assertSame($json, json_encode($this->users->searchByName($part, 10, $fields)));
    }

    public function testRelationsAreLoadedWhenTheirKeysAreSelected(): void
    {
        $user = $this->users->with('posts')->searchByName('nn', 10, ['id', 'name'])->first();

        $this->assertSame(['first', 'second'], $user->posts->pluck('title'));
    }

    public function testFieldsWithSqlInTheNameAreRejected(): void
    {
        $this->expectException(InvalidQueryException::class);

        $this->users->searchByName('a', 10, ['id', 'name; DROP TABLE users']);
    }

    public static function postCounts(): array
    {
        $anna = ['id' => 1, 'name' => 'Anna', 'postCount' => 2];
        $boris = ['id' => 2, 'name' => 'Boris', 'postCount' => 1];

        return [
            'at least one' => [1, [$anna, $boris]],
            'at least two' => [2, [$anna]],
            'at least three' => [3, []],
            'default' => [null, [$anna, $boris]],
        ];
    }

    #[DataProvider('postCounts')]
    public function testGetPostCountsGroupsAndFiltersGroups(?int $minimum, array $expected): void
    {
        $counts = $minimum === null ? $this->users->getPostCounts() : $this->users->getPostCounts($minimum);

        $this->assertSame($expected, $counts);
    }

    public static function writingMethods(): array
    {
        return [
            'rename' => ['rename', [2, 'Bob'], 1, ['Anna', 'Bob', 'Clara']],
            'rename, unknown id' => ['rename', [99, 'Bob'], 0, ['Anna', 'Boris', 'Clara']],
            'rename, quote in a name' => ['rename', [1, "O'Brien"], 1, ["O'Brien", 'Boris', 'Clara']],
            'rename, sql in a name' => [
                'rename',
                [1, "x'; DROP TABLE users; --"],
                1,
                ["x'; DROP TABLE users; --", 'Boris', 'Clara'],
            ],
            'deleteByIds' => ['deleteByIds', [[1, 2]], 2, ['Clara']],
            'deleteByIds, one' => ['deleteByIds', [[3]], 1, ['Anna', 'Boris']],
            'deleteByIds, unknown' => ['deleteByIds', [[99]], 0, ['Anna', 'Boris', 'Clara']],
            'deleteByIds, empty list' => ['deleteByIds', [[]], 0, ['Anna', 'Boris', 'Clara']],
        ];
    }

    #[DataProvider('writingMethods')]
    public function testWritingMethodsReturnAffectedRowsAndChangeTheTable(
        string $method,
        array $arguments,
        int $affected,
        array $namesAfter,
    ): void {
        $this->assertSame($affected, $this->users->{$method}(...$arguments));
        $this->assertSame($namesAfter, $this->users->getAllModels()->pluck('name'));
    }

    public function testRelationsAreLoadedByCustomMethods(): void
    {
        $user = $this->users->with('posts')->findByName('Anna');

        $this->assertSame(['first', 'second'], $user->posts->pluck('title'));
    }
}
