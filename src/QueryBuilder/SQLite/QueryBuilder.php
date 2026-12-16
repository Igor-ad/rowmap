<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\SQLite;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;

class QueryBuilder extends BaseQueryBuilder implements SqliteQueryBuilderInterface
{
    /** Joins raw SQL expressions with ||. Do not pass user input here. */
    public function concat(array $expressions, ?string $alias = null): self
    {
        $this->assertNotEmpty($expressions, 'concat');
        $this->sql .= ', ' . implode(' || ', $expressions);
        $this->sql .= $alias === null ? '' : ' AS ' . $this->quote($alias);

        return $this;
    }

    /** Must follow from() */
    public function indexedBy(string $indexName): self
    {
        $this->sql .= ' INDEXED BY ' . $this->quote($indexName);

        return $this;
    }
}
