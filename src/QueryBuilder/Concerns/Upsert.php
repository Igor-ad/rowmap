<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Upsert
{
    abstract protected function conflictClause(array $uniqueBy, array $columns): string;

    public function upsert(array $params, array $uniqueBy, ?array $update = null): self
    {
        $this->assertNotEmpty($params, 'upsert');

        return $this->upsertBatch([$params], $uniqueBy, $update);
    }

    /**
     * @param string[] $uniqueBy columns of the unique key that makes the conflict
     * @param string[]|null $update columns to change on a conflict, null means all inserted ones except $uniqueBy
     */
    public function upsertBatch(array $rows, array $uniqueBy, ?array $update = null): self
    {
        $this->insertBatch($rows);
        $columns = $this->columnsToUpdate(array_keys(reset($rows)), $uniqueBy, $update);
        $this->add(Stage::Conflict, $this->conflictClause($uniqueBy, $columns));

        return $this;
    }

    private function columnsToUpdate(array $inserted, array $uniqueBy, ?array $update): array
    {
        $update ??= array_values(array_diff($inserted, $uniqueBy));
        $this->assertInserted($uniqueBy, $inserted);
        $this->assertInserted($update, $inserted);

        return $update;
    }

    private function assertInserted(array $columns, array $inserted): void
    {
        $this->assertNotEmpty($columns, 'upsert');

        foreach ($columns as $column) {
            if (!in_array($column, $inserted, true)) {
                throw new InvalidQueryException(
                    sprintf(
                        "upsert() got the column '%s' that is not inserted.",
                        $column,
                    )
                );
            }
        }
    }
}
