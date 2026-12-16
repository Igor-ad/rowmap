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
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Closure;
use PDOStatement;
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

    /** A connection that counts the prepared queries */
    private function countingConnection(): array
    {
        $pdo = new class ('sqlite::memory:') extends PDO {
            public int $queries = 0;

            public function prepare(string $query, array $options = []): PDOStatement|false
            {
                $this->queries++;

                return parent::prepare($query, $options);
            }
        };
        ExampleSchema::create($pdo);

        return [$pdo, new Connection($pdo)];
    }

    private static function userRows(int $from, int $to): array
    {
        return array_map(
            fn(int $id): array => ['id' => $id, 'name' => "User $id", 'password' => 'x'],
            range($from, $to),
        );
    }

    public static function chunkSizes(): array
    {
        return [
            'all rows in one query' => [7, 500, 1],
            'chunks of three' => [7, 3, 3],
            'a chunk of exactly the size' => [6, 3, 2],
            'one row in a query' => [4, 1, 4],
        ];
    }

    #[DataProvider('chunkSizes')]
    public function testInsertsManyRowsInChunks(int $rows, int $chunkSize, int $queries): void
    {
        [$pdo, $connection] = $this->countingConnection();

        $inserted = $connection->insertBatch('users', self::userRows(1, $rows), $chunkSize);

        $this->assertSame($rows, $inserted);
        $this->assertSame($queries + 0, $pdo->queries);
        $this->assertSame($rows, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
        $this->assertFalse($pdo->inTransaction());
    }

    public function testChunkIsLimitedByTheNumberOfPlaceholders(): void
    {
        [$pdo, $connection] = $this->countingConnection();
        $rows = array_map(fn(int $id): array => ['userId' => $id, 'title' => 't'], range(1, 5001));

        $connection->insertBatch('posts', $rows, 1000000);

        $this->assertSame(3, $pdo->queries);
        $this->assertSame(5001, (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn());
    }

    public function testFailedChunkRollsBackTheChunksBefore(): void
    {
        [$pdo, $connection] = $this->countingConnection();
        $rows = [...self::userRows(10, 13), ...self::userRows(10, 10)];

        try {
            $connection->insertBatch('users', $rows, 2);
            $this->fail('The duplicated id must fail');
        } catch (PDOException) {
            $this->assertFalse($pdo->inTransaction());
            $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
        }
    }

    public function testBatchJoinsTheOpenTransactionAndLeavesItToTheCaller(): void
    {
        $this->pdo->beginTransaction();

        $this->connection->insertBatch('users', self::userRows(10, 11), 1);

        $this->assertTrue($this->pdo->inTransaction());
        $this->pdo->rollBack();
        $this->assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    public function testFailedBatchDoesNotCloseTheOpenTransaction(): void
    {
        $this->pdo->beginTransaction();

        try {
            $this->connection->insertBatch('users', self::userRows(1, 1));
            $this->fail('The duplicated id must fail');
        } catch (PDOException) {
            $this->assertTrue($this->pdo->inTransaction());
            $this->pdo->rollBack();
        }
    }

    public function testUpdatesManyRowsWithTheirOwnValues(): void
    {
        $rows = [
            ['id' => 1, 'name' => 'Ann', 'password' => 'a'],
            ['id' => 3, 'name' => 'Cleo', 'password' => 'c'],
            ['id' => 99, 'name' => 'Nobody', 'password' => 'n'],
        ];

        $changed = $this->connection->updateBatch('users', $rows, 'id', 1);

        $this->assertSame(2, $changed);
        $users = $this->pdo->query('SELECT id, name, password FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(
            [
                ['id' => 1, 'name' => 'Ann', 'password' => 'a'],
                ['id' => 2, 'name' => 'Boris', 'password' => $users[1]['password']],
                ['id' => 3, 'name' => 'Cleo', 'password' => 'c'],
            ],
            $users,
        );
    }

    public static function brokenBatches(): array
    {
        return [
            'insert nothing' => [fn(Connection $c) => $c->insertBatch('users', [])],
            'insert rows without columns' => [fn(Connection $c) => $c->insertBatch('users', [[]])],
            'insert rows that are not arrays' => [fn(Connection $c) => $c->insertBatch('users', ['a'])],
            'update nothing' => [fn(Connection $c) => $c->updateBatch('users', [])],
            'chunk of zero rows' => [fn(Connection $c) => $c->insertBatch('users', [['name' => 'a']], 0)],
            'negative chunk' => [fn(Connection $c) => $c->updateBatch('users', [['id' => 1, 'name' => 'a']], 'id', -5)],
        ];
    }

    #[DataProvider('brokenBatches')]
    public function testRejectsBrokenBatchesBeforeTouchingTheDatabase(Closure $run): void
    {
        $this->expectException(InvalidQueryException::class);

        $run($this->connection);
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
