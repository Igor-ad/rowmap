<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;

trait AssertsUniqueKeys
{
    private function assertUniqueKeys(array $keys): void
    {
        if (count(array_unique($keys)) !== count($keys)) {
            throw new InvalidQueryException(
                'updateBatch() got the same key in more than one row.'
            );
        }
    }
}
