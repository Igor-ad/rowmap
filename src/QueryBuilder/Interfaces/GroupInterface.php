<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface GroupInterface
{
    public function orderBy(string $field, string $direction = 'ASC'): QueryBuilderInterface;
    public function limit(int $limit, ?int $offset = null): QueryBuilderInterface;
    public function groupBy(string $field, ?string $groupByTable = null): QueryBuilderInterface;
    public function havingAvg(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function havingCount(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function havingMax(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function havingMin(string $field, string $operator, mixed $value): QueryBuilderInterface;
    public function havingSum(string $field, string $operator, mixed $value): QueryBuilderInterface;
}
