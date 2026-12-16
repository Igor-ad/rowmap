<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface QuantifiedFilterInterface
{
    public function whereAll(string $field, string $operator, string $subQuery): QueryBuilderInterface;
    public function whereAny(string $field, string $operator, string $subQuery): QueryBuilderInterface;
}
