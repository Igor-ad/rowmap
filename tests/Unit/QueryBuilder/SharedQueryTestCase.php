<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Cases of the methods that all builders share: they are replayed in the SQLite and PostgreSQL builders.
 * The cases of MySQL only syntax (the fourth value of a case) are not replayed, so nothing is skipped.
 */
abstract class SharedQueryTestCase extends QueryTestCase
{
    /** @return array<string, array> the cases that are not marked as MySQL only */
    public static function sharedQueries(): array
    {
        return array_filter(static::queries(), static fn(array $case): bool => !($case[3] ?? false));
    }

    /** Shared methods must work the same in the SQLite builder */
    #[DataProvider('sharedQueries')]
    public function testSqliteBuilderBuildsTheSameQuery(Closure $build, string $sql, array $values = []): void
    {
        $this->assertBuiltBy(SqliteQueryBuilder::class, $build, $sql, $values);
    }

    /** The same query in PostgreSQL differs only in the quotes of names */
    #[DataProvider('sharedQueries')]
    public function testPostgresqlBuilderQuotesNamesItsOwnWay(Closure $build, string $sql, array $values = []): void
    {
        $this->assertBuiltBy(PostgreSqlQueryBuilder::class, $build, str_replace('`', '"', $sql), $values);
    }

    /** @param class-string<BaseQueryBuilder> $builderClass */
    private function assertBuiltBy(string $builderClass, Closure $build, string $sql, array $values): void
    {
        self::$builderClass = $builderClass;

        try {
            $this->testBuildsQuery($build, $sql, $values);
        } finally {
            self::$builderClass = MySqlQueryBuilder::class;
        }
    }
}
