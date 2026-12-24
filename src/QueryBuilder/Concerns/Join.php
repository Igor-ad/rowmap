<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Join
{
    private function baseJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        [$name, $alias] = $this->parseTable($joinTable);
        $validOperator = $this->validateOperator($operator);
        $this->add(Stage::Join, sprintf(
            ' %s ON %s %s %s',
            $this->quoteTable($name, $alias),
            $this->column($joinField, $alias ?? $name),
            $validOperator,
            $this->column($field),
        ));

        return $this;
    }

    public function join(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->add(Stage::Join, ' JOIN');
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function leftJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->add(Stage::Join, ' LEFT JOIN');
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function rightJoin(string $joinTable, string $joinField, string $operator, string $field): self
    {
        $this->add(Stage::Join, ' RIGHT JOIN');
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function crossJoin(string $joinTable): self
    {
        $this->add(Stage::Join, ' CROSS JOIN ' . $this->quoteTable(...$this->parseTable($joinTable)));

        return $this;
    }

    public function selfJoin(string $tableAlias1, string $tableAlias2): self
    {
        if ($this->alias !== null) {
            throw new InvalidQueryException(
                'selfJoin() names the table itself, it cannot have an alias before.'
            );
        }

        $this->add(Stage::Join, sprintf(
            ' %s, %s %s',
            $this->quote($tableAlias1),
            $this->quote($this->table),
            $this->quote($tableAlias2),
        ));

        return $this;
    }
}
