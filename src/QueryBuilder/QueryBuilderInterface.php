<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder;

use Autodoctor\Rowmap\QueryBuilder\Interfaces\SelectInterface;
use Autodoctor\Rowmap\QueryBuilder\Interfaces\FilterInterface;
use Autodoctor\Rowmap\QueryBuilder\Interfaces\JoinInterface;
use Autodoctor\Rowmap\QueryBuilder\Interfaces\GroupInterface;
use Autodoctor\Rowmap\QueryBuilder\Interfaces\WriteInterface;

interface QueryBuilderInterface extends
    SelectInterface,
    FilterInterface,
    JoinInterface,
    GroupInterface,
    WriteInterface
{
    public static function make(string $table, string $sql = ''): QueryBuilderInterface;
    public function getParams(): array;
    public function getSql(): string;
}
