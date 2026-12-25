<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;

interface SelectInterface
{
    public function select(array|string $fields = '*'): QueryBuilderInterface;
    public function selectDistinct(array|string $fields = '*'): QueryBuilderInterface;
    public function selectAvg(string $field, ?string $alias = null): QueryBuilderInterface;
    public function selectCount(?string $field = null, ?string $alias = null): QueryBuilderInterface;
    public function selectMax(string $field, ?string $alias = null): QueryBuilderInterface;
    public function selectMin(string $field, ?string $alias = null): QueryBuilderInterface;
    public function selectSum(string $field, ?string $alias = null): QueryBuilderInterface;
    public function selectJoin(string $joinTable, string $field): QueryBuilderInterface;
    public function from(): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed $select */
    public function union(string $table, Closure $select): QueryBuilderInterface;
    /** @param Closure(QueryBuilderInterface): mixed $select */
    public function unionAll(string $table, Closure $select): QueryBuilderInterface;
}
