<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\MySQL;

use Autodoctor\Rowmap\QueryBuilder\Interfaces\QuantifiedFilterInterface;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface MySqlQueryBuilderInterface extends QueryBuilderInterface, QuantifiedFilterInterface
{
    public function concat(string $subQuery, ?string $alias = null): QueryBuilderInterface;
    public function useIndex(string $indexField = 'primary'): QueryBuilderInterface;
    public function forceIndex(string $indexField = 'primary'): QueryBuilderInterface;
    public function ignoreIndex(string $indexField = 'primary'): QueryBuilderInterface;
}
