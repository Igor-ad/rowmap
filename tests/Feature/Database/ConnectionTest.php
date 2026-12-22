<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Database;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Exception\UnsupportedDriverException;
use Autodoctor\Rowmap\Examples\Models\Post;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Closure;
use stdClass;

final class ConnectionTest extends DatabaseTestCase
{
    /** A PDO that only reports a driver, so no server is needed */
    private static function pdoOfDriver(string $driver): PDO
    {
        return new class ($driver) extends PDO {
            public function __construct(private readonly string $driver)
            {
            }

            public function getAttribute(int $attribute): mixed
            {
                return $this->driver;
            }

            public function setAttribute(int $attribute, mixed $value): bool
            {
                return true;
            }
        };
    }

    public static function drivers(): array
    {
        return [
            'mysql' => ['mysql', MySqlQueryBuilder::class],
            'sqlite' => ['sqlite', SqliteQueryBuilder::class],
            'postgresql' => ['pgsql', PostgreSqlQueryBuilder::class],
        ];
    }

    #[DataProvider('drivers')]
    public function testPicksTheBuilderOfTheDriver(string $driver, string $builderClass): void
    {
        $builder = (new Connection(self::pdoOfDriver($driver)))->query('users');

        $this->assertInstanceOf($builderClass, $builder);
    }

    public static function unsupportedDrivers(): array
    {
        return ['oracle' => ['oci'], 'sql server' => ['sqlsrv'], 'empty' => ['']];
    }

    #[DataProvider('unsupportedDrivers')]
    public function testUnsupportedDriverThrows(string $driver): void
    {
        $this->expectException(UnsupportedDriverException::class);
        $this->expectExceptionMessage('Unsupported PDO driver: ' . $driver);

        (new Connection(self::pdoOfDriver($driver)))->query('users');
    }

    public function testQueryStartsFromRawSql(): void
    {
        $builder = $this->connection->query('users', 'SELECT 1 FROM users')->limit(1);

        $this->assertSame('SELECT 1 FROM users LIMIT 1;', $builder->getSql());
    }

    public function testSwitchesPdoToExceptionMode(): void
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
        new Connection($pdo);

        $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
    }

    public function testDatabaseErrorsArriveAsPdoException(): void
    {
        $this->expectException(PDOException::class);

        $this->connection->run($this->connection->query('missing_table')->select()->from());
    }

    public static function boundValues(): array
    {
        return [
            'string' => ['title', 'text', 'text'],
            'empty string' => ['title', '', ''],
            'quote inside' => ['title', "it's", "it's"],
            'sql inside' => ['title', "x'; DROP TABLE posts; --", "x'; DROP TABLE posts; --"],
            'null' => ['title', null, null],
            'number' => ['userId', 7, 7],
            'number as a string' => ['userId', '7', 7],
        ];
    }

    #[DataProvider('boundValues')]
    public function testValuesAreBoundAndReadBack(string $column, mixed $value, mixed $expected): void
    {
        $values = ['userId' => 1, 'title' => 'x', $column => $value];
        $this->connection->run($this->connection->query('posts')->insert($values));
        $id = (int) $this->connection->lastInsertId();
        $row = $this->connection->fetchAssoc(
            $this->connection->query('posts')->select()->from()->where('id', '=', $id),
        )[0];

        $this->assertEquals($expected, $row[$column]);
        $this->assertSame(5, (int) $this->connection->lastInsertId());
    }

    public function testFetchesModelsOfTheGivenClass(): void
    {
        $builder = $this->connection->query('posts')->select()->from()->orderBy('id')->limit(2);
        $models = $this->connection->fetchModels($builder, Post::class);

        $this->assertContainsOnlyInstancesOf(Post::class, $models);
        $this->assertSame(['first', 'second'], array_column($models, 'title'));
    }

    public function testFetchesAssociativeRows(): void
    {
        $builder = $this->connection->query('posts')->select(['id', 'title'])->from()->where('id', '=', 3);

        $this->assertSame([['id' => 3, 'title' => 'third']], $this->connection->fetchAssoc($builder));
    }

    public function testRunReturnsTheStatementWithAffectedRows(): void
    {
        $builder = $this->connection->query('posts')->delete()->where('userId', '=', 1);

        $this->assertSame(2, $this->connection->run($builder)->rowCount());
    }

    private function select(string $table, array $fields): QueryBuilderInterface
    {
        return $this->connection->query($table)->select($fields)->from();
    }

    public function testFetchesRowsAsObjectsWithoutModels(): void
    {
        $users = $this->connection->fetchObjects($this->select('users', ['id', 'name'])->orderBy('id'));

        $this->assertContainsOnlyInstancesOf(stdClass::class, $users);
        $this->assertSame(['Anna', 'Boris', 'Clara'], array_column($users, 'name'));
    }

    public function testFetchesOneRowOrNull(): void
    {
        $found = $this->connection->fetchOne($this->select('users', ['id', 'name'])->where('id', '=', 2));
        $missing = $this->connection->fetchOne($this->select('users', ['id'])->where('id', '=', 99));

        $this->assertSame(['id' => 2, 'name' => 'Boris'], $found);
        $this->assertNull($missing);
    }

    public static function values(): array
    {
        return [
            'a count' => [fn(Connection $c) => $c->query('users')->selectCount()->from(), 3],
            'a maximum' => [fn(Connection $c) => $c->query('users')->selectMax('id')->from(), 3],
            'zero is a value' => [
                fn(Connection $c) => $c->query('users')->selectCount()->from()->where('id', '=', 99),
                0,
            ],
            'no row' => [fn(Connection $c) => $c->query('users')->select(['id'])->from()->where('id', '=', 99), null],
        ];
    }

    #[DataProvider('values')]
    public function testFetchesOneValue(Closure $build, mixed $expected): void
    {
        $this->assertSame($expected, $this->connection->fetchValue($build($this->connection)));
    }

    public function testFetchesOneColumnAsAList(): void
    {
        $this->assertSame([1, 2, 3], $this->connection->fetchColumn($this->select('users', ['id'])->orderBy('id')));
        $this->assertSame([], $this->connection->fetchColumn($this->select('users', ['id'])->where('id', '=', 99)));
    }

    public function testFetchesKeyPairs(): void
    {
        $pairs = $this->connection->fetchKeyPair($this->select('users', ['id', 'name'])->orderBy('id'));

        $this->assertSame([1 => 'Anna', 2 => 'Boris', 3 => 'Clara'], $pairs);
    }

    public function testFetchesRowsGroupedByTheFirstColumn(): void
    {
        $groups = $this->connection->fetchGrouped($this->select('posts', ['userId', 'title'])->orderBy('id'));

        $this->assertSame([1, 2, 9], array_keys($groups));
        $this->assertCount(2, $groups[1]);
        $this->assertSame(['title'], array_keys($groups[2][0]));
    }

    public function testExecuteReturnsTheNumberOfAffectedRows(): void
    {
        $builder = $this->connection->query('posts')->update(['title' => 'same'])->whereIn('userId', [1, 2]);

        $this->assertSame(3, $this->connection->execute($builder));
    }
}
