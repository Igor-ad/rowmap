<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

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
}
