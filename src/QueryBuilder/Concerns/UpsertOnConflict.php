<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

/** The conflict part of upsert in SQLite and PostgreSQL */
trait UpsertOnConflict
{
    protected function conflictClause(array $uniqueBy, array $columns): string
    {
        $key = array_map(fn(string $column): string => $this->quote($column), $uniqueBy);
        $assignments = array_map(
            fn(string $column): string => sprintf(
                '%s = excluded.%s',
                $this->quote($column),
                $this->quote($column),
            ),
            $columns,
        );

        return ' ON CONFLICT (' . implode(', ', $key) . ') DO UPDATE SET ' . implode(', ', $assignments);
    }
}
