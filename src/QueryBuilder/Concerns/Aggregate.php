<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Operation;
use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Aggregate
{
    /** Joins the list of SELECT when there is one, starts it otherwise */
    private function selectAggregate(string $aggregate, ?string $field, ?string $alias): self
    {
        $fieldString = $this->aggregateWithFieldString($aggregate, $field)
            . ($alias === null ? '' : ' AS ' . $this->quote($alias));

        if ($this->operation === Operation::Select) {
            $this->add(Stage::Columns, ", $fieldString");
        } else {
            $this->addOperation(Operation::Select, "SELECT $fieldString");
        }

        return $this;
    }

    protected function aggregateWithFieldString(string $aggregate, ?string $field = null): string
    {
        $fieldString = is_null($field) ? '*' : $this->column($field);

        return "$aggregate($fieldString)";
    }

    public function selectAvg(string $field, ?string $alias = null): self
    {
        return $this->selectAggregate('AVG', $field, $alias);
    }

    public function selectCount(?string $field = null, ?string $alias = null): self
    {
        return $this->selectAggregate('COUNT', $field, $alias);
    }

    public function selectMax(string $field, ?string $alias = null): self
    {
        return $this->selectAggregate('MAX', $field, $alias);
    }

    public function selectMin(string $field, ?string $alias = null): self
    {
        return $this->selectAggregate('MIN', $field, $alias);
    }

    public function selectSum(string $field, ?string $alias = null): self
    {
        return $this->selectAggregate('SUM', $field, $alias);
    }
}
