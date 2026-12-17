<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;

trait FilterHaving
{
    private function having(string $aggregateFunction, string $field, string $operator, mixed $value): self
    {
        $validOperator = $this->validateOperator($operator);
        $placeholder = $this->addParam($value);
        $fieldString = $this->aggregateWithFieldString($aggregateFunction, $field);
        $this->add(Stage::Having, " HAVING $fieldString $validOperator $placeholder");

        return $this;
    }

    public function havingAvg(string $field, string $operator, mixed $value): self
    {
        return $this->having('AVG', $field, $operator, $value);
    }

    public function havingCount(string $field, string $operator, mixed $value): self
    {
        return $this->having('COUNT', $field, $operator, $value);
    }

    public function havingMax(string $field, string $operator, mixed $value): self
    {
        return $this->having('MAX', $field, $operator, $value);
    }

    public function havingMin(string $field, string $operator, mixed $value): self
    {
        return $this->having('MIN', $field, $operator, $value);
    }

    public function havingSum(string $field, string $operator, mixed $value): self
    {
        return $this->having('SUM', $field, $operator, $value);
    }
}
