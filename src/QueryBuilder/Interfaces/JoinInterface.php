<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface JoinInterface
{
    public function join(
        string $joinTable,
        string $joinField,
        string $operator,
        string $field,
    ): QueryBuilderInterface;
    public function leftJoin(
        string $joinTable,
        string $joinField,
        string $operator,
        string $field,
    ): QueryBuilderInterface;
    public function rightJoin(
        string $joinTable,
        string $joinField,
        string $operator,
        string $field,
    ): QueryBuilderInterface;
    public function crossJoin(string $joinTable): QueryBuilderInterface;
    public function selfJoin(string $tableAlias1, string $tableAlias2): QueryBuilderInterface;
}
