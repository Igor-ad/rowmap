<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

trait Join
{
    private function baseJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $validOperator = $this->validateOperator($operator);
        $this->sql .= sprintf(
            ' %s ON %s %s %s',
            $this->quote($joinTable),
            $this->column($joinField, $joinTable),
            $validOperator,
            $this->column($field),
        );

        return $this;
    }

    public function join(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->sql .= ' JOIN';
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function leftJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->sql .= ' LEFT JOIN';
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function rightJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->sql .= ' RIGHT JOIN';
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function crossJoin(string $joinTable): self
    {
        $this->sql .= ' CROSS JOIN ' . $this->quote($joinTable);

        return $this;
    }

    public function selfJoin(string $tableAlias1, string $tableAlias2): self
    {
        $this->sql .= sprintf(
            ' %s, %s %s',
            $this->quote($tableAlias1),
            $this->quote($this->table),
            $this->quote($tableAlias2),
        );

        return $this;
    }
}
