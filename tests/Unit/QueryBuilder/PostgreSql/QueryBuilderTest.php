<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder\PostgreSql;

use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Compares strings only: these queries need a PostgreSQL server to be executed */
final class QueryBuilderTest extends TestCase
{
    public static function queries(): array
    {
        $users = static fn() => QueryBuilder::make('users')->select()->from();
        $select = 'SELECT * FROM "users"';

        return [
            'ilike' => [
                fn() => $users()->whereILike('name', 'a%')->andILikeWhere('name', 'b%')->orILikeWhere('name', 'c%'),
                "$select WHERE \"users\".\"name\" ILIKE :param1"
                    . ' AND "users"."name" ILIKE :param2'
                    . ' OR "users"."name" ILIKE :param3',
            ],
            'concat' => [fn() => QueryBuilder::make('users')->select(['id'])->concat("name, ' ', age", 'label')->from(),
                "SELECT \"users\".\"id\", CONCAT(name, ' ', age) AS \"label\" FROM \"users\""],
            'all' => [fn() => $users()->whereAll('id', '>', 'SELECT 1'),
                "$select WHERE \"users\".\"id\" > ALL (SELECT 1)"],
            'any' => [fn() => $users()->whereAny('id', '=', 'SELECT 1'),
                "$select WHERE \"users\".\"id\" = ANY (SELECT 1)"],
        ];
    }

    #[DataProvider('queries')]
    public function testBuildsQuery(Closure $build, string $sql): void
    {
        $this->assertSame("$sql;", $build()->getSql());
    }
}
