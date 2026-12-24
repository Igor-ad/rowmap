<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\PostgreSql;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Concerns\QuantifiedFilter;
use Autodoctor\Rowmap\QueryBuilder\Concerns\UpsertOnConflict;
use Autodoctor\Rowmap\QueryBuilder\Operation;
use Autodoctor\Rowmap\QueryBuilder\Stage;

class QueryBuilder extends BaseQueryBuilder implements PostgreSqlQueryBuilderInterface
{
    use QuantifiedFilter;
    use UpsertOnConflict;

    protected const string QUOTE = '"';

    /** PostgreSQL has no ORDER BY and LIMIT in UPDATE and DELETE */
    protected function clausesOf(Operation $operation): array
    {
        $clauses = parent::clausesOf($operation);

        return $operation === Operation::Update || $operation === Operation::Delete
            ? array_filter($clauses, fn(Stage $stage): bool => $stage !== Stage::Order && $stage !== Stage::Limit)
            : $clauses;
    }

    /** Takes a raw SQL list of arguments. Do not pass user input here. */
    public function concat(string $subQuery, ?string $alias = null): self
    {
        $this->add(
            Stage::Columns,
            ", CONCAT($subQuery)" . ($alias === null ? '' : ' AS ' . $this->quote($alias)),
        );

        return $this;
    }

    public function whereILike(string $field, string $pattern): self
    {
        return $this->iLike(Stage::Where, 'WHERE', $field, $pattern);
    }

    public function andILikeWhere(string $field, string $pattern): self
    {
        return $this->iLike(Stage::WhereConditions, 'AND', $field, $pattern);
    }

    public function orILikeWhere(string $field, string $pattern): self
    {
        return $this->iLike(Stage::WhereConditions, 'OR', $field, $pattern);
    }

    private function iLike(Stage $stage, string $keyword, string $field, string $pattern): self
    {
        $this->add($stage, sprintf(
            ' %s %s ILIKE %s',
            $keyword,
            $this->column($field),
            $this->addParam($pattern),
        ));

        return $this;
    }
}
