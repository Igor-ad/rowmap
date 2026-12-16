<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\MySQL;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Concerns\QuantifiedFilter;

class QueryBuilder extends BaseQueryBuilder implements MySqlQueryBuilderInterface
{
    use QuantifiedFilter;

    public function concat(string $subQuery, ?string $alias = null): self
    {
        $this->sql .= ', CONCAT(' . $subQuery . ')';
        $this->sql .= $alias === null ? '' : ' AS ' . $this->quote($alias);

        return $this;
    }

    public function useIndex(string $indexField = 'primary'): self
    {
        $this->sql .= ' USE INDEX (' . $this->quote($indexField) . ')';

        return $this;
    }

    public function forceIndex(string $indexField = 'primary'): self
    {
        $this->sql .= ' FORCE INDEX (' . $this->quote($indexField) . ')';

        return $this;
    }
}
