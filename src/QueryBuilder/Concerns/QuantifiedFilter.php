<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

/** ALL and ANY conditions, SQLite does not have them */
trait QuantifiedFilter
{
    public function whereAll(string $field, string $operator, string $subQuery): self
    {
        $validOperator = $this->validateOperator($operator);

        $this->sql .= sprintf(' WHERE %s %s ALL (%s)', $this->column($field), $validOperator, $subQuery);

        return $this;
    }

    public function whereAny(string $field, string $operator, string $subQuery): self
    {
        $validOperator = $this->validateOperator($operator);

        $this->sql .= sprintf(' WHERE %s %s ANY (%s)', $this->column($field), $validOperator, $subQuery);

        return $this;
    }
}
