<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use PDO;
use Throwable;

/**
 * Inserts and updates many rows with few queries. The class that uses it has a PDO in `$pdo`
 * and the methods query() and execute().
 */
trait WritesBatches
{
    /** Rows in one query of insertBatch() and updateBatch() unless another size is given */
    public const int DEFAULT_CHUNK_SIZE = 500;

    /**
     * A query never gets more placeholders than this. The databases allow 32766 (SQLite) or 65535 (PostgreSQL),
     * but PDO binds named placeholders slower and slower: 10000 of them take 20 times longer than 2000.
     */
    private const int MAX_PLACEHOLDERS = 5000;

    abstract public function query(string $table, string $sql = ''): QueryBuilderInterface;

    abstract public function execute(QueryBuilderInterface $builder): int;

    /**
     * Inserts the rows with as few queries as possible: one query per chunk of rows.
     * All chunks are saved in one transaction (or in the transaction that is already open).
     *
     * @return int the number of inserted rows
     */
    public function insertBatch(string $table, array $rows, int $chunkSize = self::DEFAULT_CHUNK_SIZE): int
    {
        $placeholdersPerRow = $this->columnCount($rows, 'insertBatch');

        return $this->runInChunks(
            $rows,
            $this->rowsPerQuery($chunkSize, $placeholdersPerRow),
            fn(array $chunk) => $this->query($table)->insertBatch($chunk),
        );
    }

    /**
     * Updates every row by its key with its own values, one query per chunk of rows, in one transaction.
     *
     * @return int the number of changed rows (MySQL does not count the rows that kept their values)
     */
    public function updateBatch(
        string $table,
        array $rows,
        string $key = 'id',
        int $chunkSize = self::DEFAULT_CHUNK_SIZE,
    ): int {
        $placeholdersPerRow = 2 * ($this->columnCount($rows, 'updateBatch') - 1) + 1;

        return $this->runInChunks(
            $rows,
            $this->rowsPerQuery($chunkSize, $placeholdersPerRow),
            fn(array $chunk) => $this->query($table)->updateBatch($chunk, $key),
        );
    }

    private function columnCount(array $rows, string $method): int
    {
        $first = reset($rows);

        if (!is_array($first) || $first === []) {
            throw new InvalidQueryException(
                sprintf(
                    '%s() needs at least one row with at least one column',
                    $method,
                )
            );
        }

        return count($first);
    }

    private function rowsPerQuery(int $chunkSize, int $placeholdersPerRow): int
    {
        if ($chunkSize < 1) {
            throw new InvalidQueryException(
                sprintf(
                    'The chunk size must be at least 1, %d given',
                    $chunkSize,
                )
            );
        }

        return max(1, min($chunkSize, intdiv(self::MAX_PLACEHOLDERS, $placeholdersPerRow)));
    }

    /** @param Closure(array): QueryBuilderInterface $buildQuery */
    private function runInChunks(array $rows, int $rowsPerQuery, Closure $buildQuery): int
    {
        /** @var PDO $pdo */
        $pdo = $this->pdo;
        $ownTransaction = !$pdo->inTransaction();
        $ownTransaction && $pdo->beginTransaction();
        $affected = 0;

        try {
            foreach (array_chunk(array_values($rows), $rowsPerQuery) as $chunk) {
                $affected += $this->execute($buildQuery($chunk));
            }
        } catch (Throwable $exception) {
            $ownTransaction && $pdo->rollBack();

            throw $exception;
        }

        $ownTransaction && $pdo->commit();

        return $affected;
    }
}
