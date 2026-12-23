<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\MySQL;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Concerns\QuantifiedFilter;
use Autodoctor\Rowmap\QueryBuilder\Stage;

class QueryBuilder extends BaseQueryBuilder implements MySqlQueryBuilderInterface
{
    use QuantifiedFilter;

    /** MySQL takes any unique key of the table, $uniqueBy is not written */
    protected function conflictClause(array $uniqueBy, array $columns): string
    {
        $assignments = array_map(
            fn(string $column): string => sprintf(
                '%s = VALUES(%s)',
                $this->quote($column),
                $this->quote($column),
            ),
            $columns,
        );

        return ' ON DUPLICATE KEY UPDATE ' . implode(', ', $assignments);
    }

    public function concat(string $subQuery, ?string $alias = null): self
    {
        $this->add(
            Stage::Columns,
            ', CONCAT(' . $subQuery . ')' . ($alias === null ? '' : ' AS ' . $this->quote($alias)),
        );

        return $this;
    }

    public function useIndex(string $indexField = 'primary'): self
    {
        $this->add(Stage::Hints, ' USE INDEX (' . $this->quote($indexField) . ')');

        return $this;
    }

    public function forceIndex(string $indexField = 'primary'): self
    {
        $this->add(Stage::Hints, ' FORCE INDEX (' . $this->quote($indexField) . ')');

        return $this;
    }

    public function ignoreIndex(string $indexField = 'primary'): self
    {
        $this->add(Stage::Hints, ' IGNORE INDEX (' . $this->quote($indexField) . ')');

        return $this;
    }
}
