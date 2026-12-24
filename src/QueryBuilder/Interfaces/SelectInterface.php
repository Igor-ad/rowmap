<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface SelectInterface
{
    public function select(array|string $fields = '*'): QueryBuilderInterface;
    public function selectDistinct(array|string $fields = '*'): QueryBuilderInterface;
    public function selectAvg(string $field): QueryBuilderInterface;
    public function selectCount(?string $field = null): QueryBuilderInterface;
    public function selectMax(string $field): QueryBuilderInterface;
    public function selectMin(string $field): QueryBuilderInterface;
    public function selectSum(string $field): QueryBuilderInterface;
    public function selectJoin(string $joinTable, string $field): QueryBuilderInterface;
    public function from(): QueryBuilderInterface;
}
