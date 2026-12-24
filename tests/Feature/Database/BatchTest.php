<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Database;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use Closure;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;

final class BatchTest extends DatabaseTestCase
{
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

    public function testFailedBatchUndoesOnlyItsOwnChunksInTheOpenTransaction(): void
    {
        $this->pdo->beginTransaction();
        $this->connection->insertBatch('users', self::userRows(10, 10));

        try {
            $this->connection->insertBatch('users', [...self::userRows(11, 11), ...self::userRows(1, 1)], 1);
            $this->fail('The duplicated id must fail');
        } catch (PDOException) {
            $ids = $this->pdo->query('SELECT id FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
            $this->assertSame([1, 2, 3, 10], $ids);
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

    public function testUpsertsManyRowsInChunks(): void
    {
        [$pdo, $connection] = $this->countingConnection();
        $connection->insertBatch('users', self::userRows(1, 2));
        $pdo->queries = 0;
        $rows = array_map(
            fn(array $row): array => [...$row, 'name' => "New {$row['id']}"],
            self::userRows(1, 5),
        );

        $affected = $connection->upsertBatch('users', $rows, ['id'], ['name'], 2);

        $this->assertSame(5, $affected);
        $this->assertSame(3, $pdo->queries);
        $this->assertSame(
            ['New 1', 'New 2', 'New 3', 'New 4', 'New 5'],
            $pdo->query('SELECT name FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN),
        );
        $this->assertFalse($pdo->inTransaction());
    }

    public function testFailedUpsertChunkRollsBackTheChunksBefore(): void
    {
        $rows = [['id' => 1, 'name' => 'Changed', 'password' => 'x'], ['id' => 10]];

        try {
            $this->connection->upsertBatch('users', $rows, ['id'], ['name'], 1);
            $this->fail('The row without the columns must fail');
        } catch (InvalidQueryException) {
            $this->assertFalse($this->pdo->inTransaction());
            $name = $this->pdo->query('SELECT name FROM users WHERE id = 1')->fetchColumn();
            $this->assertSame('Anna', $name);
        }
    }

    public static function repeatedKeyChunkSizes(): array
    {
        return ['both rows in one chunk' => [500], 'rows in different chunks' => [1]];
    }

    #[DataProvider('repeatedKeyChunkSizes')]
    public function testRejectsAKeyRepeatedInABatchUpdate(int $chunkSize): void
    {
        $rows = [['id' => 1, 'name' => 'first'], ['id' => 1, 'name' => 'second']];

        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage('the same key');

        $this->connection->updateBatch('users', $rows, 'id', $chunkSize);
    }

    public static function brokenBatches(): array
    {
        return [
            'insert nothing' => [fn(Connection $c) => $c->insertBatch('users', [])],
            'insert rows without columns' => [fn(Connection $c) => $c->insertBatch('users', [[]])],
            'insert rows that are not arrays' => [fn(Connection $c) => $c->insertBatch('users', ['a'])],
            'update nothing' => [fn(Connection $c) => $c->updateBatch('users', [])],
            'upsert nothing' => [fn(Connection $c) => $c->upsertBatch('users', [], ['id'])],
            'upsert without a key' => [fn(Connection $c) => $c->upsertBatch('users', [['id' => 1, 'name' => 'a']], [])],
            'upsert of a column that is not inserted' => [
                fn(Connection $c) => $c->upsertBatch('users', [['id' => 1]], ['id'], ['name']),
            ],
            'chunk of zero rows' => [fn(Connection $c) => $c->insertBatch('users', [['name' => 'a']], 0)],
            'negative chunk' => [
                fn(Connection $c) => $c->updateBatch('users', [['id' => 1, 'name' => 'a']], 'id', -5)
            ],
        ];
    }

    #[DataProvider('brokenBatches')]
    public function testRejectsBrokenBatchesBeforeTouchingTheDatabase(Closure $run): void
    {
        $this->expectException(InvalidQueryException::class);

        $run($this->connection);
    }
}
