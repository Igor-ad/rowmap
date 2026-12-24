<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;
use Closure;

trait FilterGroup
{
    public function whereGroup(Closure $conditions): self
    {
        $this->group(Stage::Where, 'WHERE', $conditions);

        return $this;
    }

    public function andWhereGroup(Closure $conditions): self
    {
        $this->group(Stage::WhereConditions, 'AND', $conditions);

        return $this;
    }

    public function orWhereGroup(Closure $conditions): self
    {
        $this->group(Stage::WhereConditions, 'OR', $conditions);

        return $this;
    }
}
