<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;

interface FilterInterface
{
    public function where(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function andWhere(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function orWhere(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function whereNot(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function andNotWhere(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function orNotWhere(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function whereColumn(string $field, string $operator, string $otherField): QueryBuilderInterface;
    public function andWhereColumn(string $field, string $operator, string $otherField): QueryBuilderInterface;
    public function orWhereColumn(string $field, string $operator, string $otherField): QueryBuilderInterface;
    public function whereIsNull(string $field): QueryBuilderInterface;
    public function whereIsNotNull(string $field): QueryBuilderInterface;
    public function andIsNullWhere(string $field): QueryBuilderInterface;
    public function andIsNotNullWhere(string $field): QueryBuilderInterface;
    public function orIsNullWhere(string $field): QueryBuilderInterface;
    public function orIsNotNullWhere(string $field): QueryBuilderInterface;
    /** @param Closure(FilterInterface): mixed $conditions */
    public function whereGroup(Closure $conditions): QueryBuilderInterface;
    /** @param Closure(FilterInterface): mixed $conditions */
    public function andWhereGroup(Closure $conditions): QueryBuilderInterface;
    /** @param Closure(FilterInterface): mixed $conditions */
    public function orWhereGroup(Closure $conditions): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function whereExists(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function whereNotExists(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function andExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function andNotExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function orExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $conditions */
    public function orNotExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): QueryBuilderInterface;
    public function whereMultiFilterEqual(array $filters = []): QueryBuilderInterface;
    public function andMultiFilterEqualWhere(array $filters = []): QueryBuilderInterface;
    public function whereMultiFilter(array $filters = []): QueryBuilderInterface;
    public function andMultiFilterWhere(array $filters = []): QueryBuilderInterface;
    public function whereBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    public function whereNotBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    public function andBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    public function andNotBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    public function orBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    public function orNotBetween(string $field, mixed $from, mixed $to): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function whereIn(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function whereNotIn(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function andInWhere(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function andNotInWhere(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function orInWhere(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed|null $select */
    public function orNotInWhere(string $field, array|string $params, ?Closure $select = null): QueryBuilderInterface;
    public function whereLike(string $field, string $pattern): QueryBuilderInterface;
    public function whereNotLike(string $field, string $pattern): QueryBuilderInterface;
    public function andLikeWhere(string $field, string $pattern): QueryBuilderInterface;
    public function andNotLikeWhere(string $field, string $pattern): QueryBuilderInterface;
    public function orLikeWhere(string $field, string $pattern): QueryBuilderInterface;
    public function orNotLikeWhere(string $field, string $pattern): QueryBuilderInterface;
}
