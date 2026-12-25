<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Operation;

trait Aggregate
{
    private function selectAggregate(string $aggregate, ?string $field = null): self
    {
        $fieldString = $this->aggregateWithFieldString($aggregate, $field);
        $this->addOperation(Operation::Select, "SELECT $fieldString");

        return $this;
    }

    protected function aggregateWithFieldString(string $aggregate, ?string $field = null): string
    {
        $fieldString = is_null($field) ? '*' : $this->column($field);

        return "$aggregate($fieldString)";
    }

    public function selectAvg(string $field): self
    {
        return $this->selectAggregate('AVG', $field);
    }

    public function selectCount(?string $field = null): self
    {
        return $this->selectAggregate('COUNT', $field);
    }

    public function selectMax(string $field): self
    {
        return $this->selectAggregate('MAX', $field);
    }

    public function selectMin(string $field): self
    {
        return $this->selectAggregate('MIN', $field);
    }

    public function selectSum(string $field): self
    {
        return $this->selectAggregate('SUM', $field);
    }
}
