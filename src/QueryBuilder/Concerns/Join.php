<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Stage;
use Closure;

trait Join
{
    private function baseJoin(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): self {
        [$name, $alias] = $this->parseTable($joinTable);
        $on = match (true) {
            $joinField instanceof Closure && $operator === null && $field === null
                => $this->conditionsSql($joinTable, $joinField),
            is_string($joinField) && $operator !== null && $field !== null => sprintf(
                '%s %s %s',
                $this->column($joinField, $alias ?? $name),
                $this->validateOperator($operator),
                $this->column($field),
            ),
            default => throw new InvalidQueryException(
                'A join takes either a column, an operator and a column, or a closure.'
            ),
        };
        $this->add(Stage::Join, sprintf(' %s ON %s', $this->quoteTable($name, $alias), $on));

        return $this;
    }

    public function join(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): self {
        $this->add(Stage::Join, ' JOIN');
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function leftJoin(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): self {
        $this->add(Stage::Join, ' LEFT JOIN');
        $this->baseJoin($joinTable, $joinField, $operator, $field);

        return $this;
    }

    public function rightJoin(
        string $joinTable,
        string|Closure $joinField,
        ?string $operator = null,
        ?string $field = null,
    ): self {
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
