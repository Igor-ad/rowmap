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
}
