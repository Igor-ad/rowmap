<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\SQLite;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface SqliteQueryBuilderInterface extends QueryBuilderInterface
{
    public function concat(array $expressions, ?string $alias = null): QueryBuilderInterface;
    public function indexedBy(string $indexName): QueryBuilderInterface;
    public function notIndexed(): QueryBuilderInterface;
}
