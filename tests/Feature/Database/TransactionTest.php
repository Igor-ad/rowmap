<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Database;

use Autodoctor\Rowmap\Exception\TransactionException;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PDOException;
use RuntimeException;

final class TransactionTest extends DatabaseTestCase
{
    public function testTransactionCommitsAndReturnsTheResultOfTheCallback(): void
    {
        $result = $this->connection->transaction(function (): string {
            $this->connection->insertBatch('users', self::userRows(10, 11));
            $this->assertTrue($this->pdo->inTransaction());

            return 'done';
        });

        $this->assertSame('done', $result);
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame(5, $this->countOfUsers());
    }

    public function testTransactionRollsBackAndPassesTheExceptionOn(): void
    {
        try {
            $this->connection->transaction(function (): void {
                $this->connection->insertBatch('users', self::userRows(10, 11));

                throw new RuntimeException('stop');
            });
            $this->fail('The exception must arrive');
        } catch (RuntimeException $exception) {
            $this->assertSame('stop', $exception->getMessage());
            $this->assertFalse($this->pdo->inTransaction());
            $this->assertSame(3, $this->countOfUsers());
        }
    }

    public function testTransactionOpenedByTheApplicationIsNotCommitted(): void
    {
        $this->pdo->beginTransaction();

        $this->connection->transaction(
            fn() => $this->connection->insertBatch('users', self::userRows(10, 11)),
        );

        $this->assertTrue($this->pdo->inTransaction());
        $this->pdo->rollBack();
        $this->assertSame(3, $this->countOfUsers());
    }

    public function testTransactionClosedInTheCallbackDoesNotHideTheException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->connection->transaction(function (): void {
            $this->pdo->commit();

            throw new RuntimeException('stop');
        });
    }

    private function addUser(int $id): void
    {
        $this->connection->insertBatch('users', self::userRows($id, $id));
    }

    public function testExplicitCommitAndRollBack(): void
    {
        $transaction = $this->connection->beginTransaction();
        $this->addUser(10);
        $transaction->commit();

        $transaction = $this->connection->beginTransaction();
        $this->addUser(11);
        $transaction->rollBack();

        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame(4, $this->countOfUsers());
    }

    public function testInnerRollBackKeepsTheOuterChanges(): void
    {
        $outer = $this->connection->beginTransaction();
        $this->addUser(10);
        $inner = $this->connection->beginTransaction();
        $this->addUser(11);
        $inner->rollBack();
        $outer->commit();

        $this->assertSame(4, $this->countOfUsers());
    }

    public function testCaughtInnerFailureKeepsOnlyTheOuterChanges(): void
    {
        $this->connection->transaction(function (): void {
            $this->addUser(10);

            try {
                $this->connection->transaction(function (): void {
                    $this->addUser(11);

                    throw new RuntimeException('stop');
                });
            } catch (RuntimeException) {
            }
        });

        $this->assertSame(4, $this->countOfUsers());
    }

    public function testOuterRollBackUndoesTheCommittedInnerOne(): void
    {
        $outer = $this->connection->beginTransaction();
        $this->connection->transaction(fn() => $this->addUser(10));
        $outer->rollBack();

        $this->assertSame(3, $this->countOfUsers());
    }

    public function testOuterCannotBeCommittedBeforeTheInnerOne(): void
    {
        $outer = $this->connection->beginTransaction();
        $this->connection->beginTransaction();

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessage('still open');

        $outer->commit();
    }

    public function testOuterRollBackEndsTheInnerOne(): void
    {
        $outer = $this->connection->beginTransaction();
        $inner = $this->connection->beginTransaction();
        $outer->rollBack();
        $this->connection->beginTransaction();

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessage('already ended');

        $inner->commit();
    }

    public function testTransactionClosedOutsideCannotBeCommitted(): void
    {
        $transaction = $this->connection->beginTransaction();
        $this->pdo->commit();
        $transaction->rollBack();

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessage('Nothing to commit');

        $transaction->commit();
    }

    public function testFailedCommitIsRolledBack(): void
    {
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('CREATE TABLE notes (userId INT REFERENCES users (id) DEFERRABLE INITIALLY DEFERRED)');

        try {
            $this->connection->transaction(fn() => $this->pdo->exec('INSERT INTO notes VALUES (99)'));
            $this->fail('The commit must fail');
        } catch (PDOException) {
            $this->assertFalse($this->pdo->inTransaction());
        }
    }

    private function countOfUsers(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
