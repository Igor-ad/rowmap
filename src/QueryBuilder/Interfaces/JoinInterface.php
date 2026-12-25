<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;

interface JoinInterface
{
    /** @param string|Closure(FilterInterface): mixed $joinField a column or the conditions of ON */
    public function join(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): QueryBuilderInterface;
    /** @param string|Closure(FilterInterface): mixed $joinField a column or the conditions of ON */
    public function leftJoin(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): QueryBuilderInterface;
    /** @param string|Closure(FilterInterface): mixed $joinField a column or the conditions of ON */
    public function rightJoin(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): QueryBuilderInterface;
    public function crossJoin(string $joinTable): QueryBuilderInterface;
}
