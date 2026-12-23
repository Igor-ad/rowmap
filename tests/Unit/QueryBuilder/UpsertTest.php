<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UpsertTest extends TestCase
{
    private const array ROW = ['sku' => 'a', 'name' => 'n', 'price' => 5];

    public static function dialects(): array
    {
        $onConflict = 'INSERT INTO "products" ("sku", "name", "price") VALUES (:param1, :param2, :param3)'
            . ' ON CONFLICT ("sku") DO UPDATE SET "name" = excluded."name", "price" = excluded."price";';

        return [
            'MySQL' => [
                MySqlQueryBuilder::class,
                'INSERT INTO `products` (`sku`, `name`, `price`) VALUES (:param1, :param2, :param3)'
                . ' ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `price` = VALUES(`price`);',
            ],
            'SQLite' => [SqliteQueryBuilder::class, str_replace('"', '`', $onConflict)],
            'PostgreSQL' => [PostgreSqlQueryBuilder::class, $onConflict],
        ];
    }

    #[DataProvider('dialects')]
    public function testUpdatesAllColumnsExceptTheKeyByDefault(string $builder, string $sql): void
    {
        $query = $builder::make('products')->upsert(self::ROW, ['sku']);

        $this->assertSame($sql, $query->getSql());
        $this->assertSame(['a', 'n', 5], array_column($query->getParams(), 'value'));
    }

    public function testUpdatesOnlyTheGivenColumnsOfABatch(): void
    {
        $query = PostgreSqlQueryBuilder::make('products')
            ->upsertBatch([self::ROW, self::ROW], ['sku', 'name'], ['price']);

        $this->assertStringEndsWith(
            ':param6) ON CONFLICT ("sku", "name") DO UPDATE SET "price" = excluded."price";',
            $query->getSql(),
        );
    }

    public static function invalidCalls(): array
    {
        $users = static fn() => MySqlQueryBuilder::make('users');

        return [
            'no values' => [fn() => $users()->upsert([], ['id'])],
            'no rows' => [fn() => $users()->upsertBatch([], ['id'])],
            'no key' => [fn() => $users()->upsert(['id' => 1, 'a' => 2], [])],
            'key that is not inserted' => [fn() => $users()->upsert(['a' => 2], ['id'])],
            'empty list to update' => [fn() => $users()->upsert(['id' => 1, 'a' => 2], ['id'], [])],
            'nothing but the key' => [fn() => $users()->upsert(['id' => 1], ['id'])],
            'update of a column that is not inserted' => [fn() => $users()->upsert(['id' => 1], ['id'], ['a'])],
        ];
    }

    #[DataProvider('invalidCalls')]
    public function testRejectsInvalidCalls(Closure $build): void
    {
        $this->expectException(InvalidQueryException::class);

        $build();
    }
}
