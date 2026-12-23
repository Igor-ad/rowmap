<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Interfaces;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;

interface WriteInterface
{
    public function delete(): QueryBuilderInterface;
    public function insert(array $params): QueryBuilderInterface;
    public function update(array $params): QueryBuilderInterface;
    public function insertBatch(array $rows): QueryBuilderInterface;
    public function updateBatch(array $rows, string $key = 'id'): QueryBuilderInterface;
    public function upsert(array $params, array $uniqueBy, ?array $update = null): QueryBuilderInterface;
    public function upsertBatch(array $rows, array $uniqueBy, ?array $update = null): QueryBuilderInterface;
}
