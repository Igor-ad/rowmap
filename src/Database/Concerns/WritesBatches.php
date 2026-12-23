<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use Throwable;

trait WritesBatches
{
    public const int DEFAULT_CHUNK_SIZE = 500;

    private const int MAX_PLACEHOLDERS = 5000;

    abstract public function query(string $table, string $sql = ''): QueryBuilderInterface;

    abstract public function execute(QueryBuilderInterface $builder): int;

    abstract public function transaction(Closure $callback): mixed;

    /**
     * @return int the number of inserted rows
     * @throws Throwable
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
     * Inserts the rows, the ones whose key exists are updated. MySQL counts an updated row as two.
     *
     * @return int the number of affected rows
     * @throws Throwable
     */
    public function upsertBatch(
        string $table,
        array $rows,
        array $uniqueBy,
        ?array $update = null,
        int $chunkSize = self::DEFAULT_CHUNK_SIZE,
    ): int {
        $placeholdersPerRow = $this->columnCount($rows, 'upsertBatch');

        return $this->runInChunks(
            $rows,
            $this->rowsPerQuery($chunkSize, $placeholdersPerRow),
            fn(array $chunk) => $this->query($table)->upsertBatch($chunk, $uniqueBy, $update),
        );
    }

    /**
     * @return int the number of changed rows (MySQL does not count the rows that kept their values)
     * @throws Throwable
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
                    '%s() needs at least one row with at least one column.',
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
                    'The chunk size must be at least 1, %d given.',
                    $chunkSize,
                )
            );
        }

        return max(1, min($chunkSize, intdiv(self::MAX_PLACEHOLDERS, $placeholdersPerRow)));
    }

    /**
     * @param Closure(array): QueryBuilderInterface $buildQuery
     * @throws Throwable
     */
    private function runInChunks(array $rows, int $rowsPerQuery, Closure $buildQuery): int
    {
        return $this->transaction(function () use ($rows, $rowsPerQuery, $buildQuery): int {
            $affected = 0;

            foreach (array_chunk(array_values($rows), $rowsPerQuery) as $chunk) {
                $affected += $this->execute($buildQuery($chunk));
            }

            return $affected;
        });
    }
}
