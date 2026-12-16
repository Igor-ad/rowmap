<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\PostgreSql;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Concerns\QuantifiedFilter;

class QueryBuilder extends BaseQueryBuilder implements PostgreSqlQueryBuilderInterface
{
    use QuantifiedFilter;

    protected const string QUOTE = '"';

    /** Takes a raw SQL list of arguments. Do not pass user input here. */
    public function concat(string $subQuery, ?string $alias = null): self
    {
        $this->sql .= ", CONCAT($subQuery)";
        $this->sql .= $alias === null ? '' : ' AS ' . $this->quote($alias);

        return $this;
    }

    /** LIKE is case sensitive in PostgreSQL, ILIKE is not */
    public function whereILike(string $field, string $pattern): self
    {
        return $this->iLike('WHERE', $field, $pattern);
    }

    public function andILikeWhere(string $field, string $pattern): self
    {
        return $this->iLike('AND', $field, $pattern);
    }

    public function orILikeWhere(string $field, string $pattern): self
    {
        return $this->iLike('OR', $field, $pattern);
    }

    private function iLike(string $keyword, string $field, string $pattern): self
    {
        $this->sql .= sprintf(
            ' %s %s ILIKE %s',
            $keyword,
            $this->column($field),
            $this->addParam($pattern),
        );

        return $this;
    }
}
