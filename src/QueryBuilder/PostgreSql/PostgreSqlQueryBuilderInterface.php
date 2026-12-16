<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\PostgreSql;

use Autodoctor\Rowmap\QueryBuilder\Interfaces\QuantifiedFilterInterface;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface PostgreSqlQueryBuilderInterface extends QueryBuilderInterface, QuantifiedFilterInterface
{
    public function concat(string $subQuery, ?string $alias = null): QueryBuilderInterface;
    public function whereILike(string $field, string $pattern): QueryBuilderInterface;
    public function andILikeWhere(string $field, string $pattern): QueryBuilderInterface;
    public function orILikeWhere(string $field, string $pattern): QueryBuilderInterface;
}
