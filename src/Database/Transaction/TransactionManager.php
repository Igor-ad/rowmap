<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Transaction;

use Autodoctor\Rowmap\Exception\TransactionException;
use PDO;

class TransactionManager
{
    /** @var list<Transaction> */
    private array $levels = [];

    private int $savePoints = 0;

    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public function begin(): Transaction
    {
        $savepoint = $this->pdo->inTransaction() ? 'rowmap_' . ++$this->savePoints : null;

        if ($savepoint === null) {
            $this->levels = [];
            $this->pdo->beginTransaction();
        } else {
            $this->pdo->exec('SAVEPOINT ' . $savepoint);
        }

        return $this->levels[] = new Transaction($this, $savepoint);
    }

    public function commit(Transaction $transaction): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->levels = [];

            throw new TransactionException(
                'Nothing to commit: the transaction was closed outside of this object, for example by DDL in MySQL.'
            );
        }

        if ($this->position($transaction) !== count($this->levels) - 1) {
            throw new TransactionException('An inner transaction is still open, end it first.');
        }

        $transaction->savepoint === null
            ? $this->pdo->commit()
            : $this->pdo->exec('RELEASE SAVEPOINT ' . $transaction->savepoint);

        array_pop($this->levels);
    }

    public function rollBack(Transaction $transaction): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->levels = [];

            return;
        }

        $position = $this->position($transaction);

        if ($transaction->savepoint === null) {
            $this->pdo->rollBack();
        } else {
            $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $transaction->savepoint);
            $this->pdo->exec('RELEASE SAVEPOINT ' . $transaction->savepoint);
        }

        array_splice($this->levels, $position);
    }

    private function position(Transaction $transaction): int
    {
        $position = array_search($transaction, $this->levels, true);

        return $position === false
            ? throw new TransactionException('The transaction is already ended.')
            : $position;
    }
}
