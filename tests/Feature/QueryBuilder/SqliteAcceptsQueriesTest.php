<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\QueryBuilder;

use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\AggregateTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\AliasTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\FilterGroupTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\FilterTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\GroupTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\JoinTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\SelectTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\SubQueryTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\UnionTest;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\SQLite\QueryBuilderTest as SqliteCases;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\WriteTest;
use Closure;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * SQLite (in memory) compiles every query of the unit tests too.
 * The cases are the ones of the unit tests: the SQL is written once.
 * The PostgreSQL only syntax is checked by the integration tests on a real server.
 */
final class SqliteAcceptsQueriesTest extends TestCase
{
    public static function queries(): array
    {
        $cases = [];

        $classes = [
            SelectTest::class,
            AggregateTest::class,
            SubQueryTest::class,
            UnionTest::class,
            FilterTest::class,
            FilterGroupTest::class,
            AliasTest::class,
            JoinTest::class,
            GroupTest::class,
            WriteTest::class,
        ];

        foreach ($classes as $class) {
            foreach ($class::sharedQueries() as $name => $case) {
                $cases[$class . ': ' . $name] = $case;
            }
        }

        foreach (SqliteCases::queries() as $name => $case) {
            $cases['SQLite builder: ' . $name] = $case;
        }

        return $cases;
    }

    #[DataProvider('queries')]
    public function testDatabaseAcceptsQuery(
        Closure $build,
        string $sql,
        array $values = [],
        bool $mysqlOnly = false,
    ): void {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite is not enabled');
        }

        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE users (id INTEGER, name TEXT, age INTEGER, parentId INTEGER)');
        $pdo->exec('CREATE TABLE posts (id INTEGER, userId INTEGER, title TEXT)');
        $pdo->exec('CREATE INDEX users_name ON users (name)');

        $this->assertNotFalse($pdo->prepare($build()->getSql()));
    }
}
