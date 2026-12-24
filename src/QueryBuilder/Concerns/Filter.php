<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;
use Closure;

trait Filter
{
    private function filter(Stage $stage, string $keyword, string $field, string $operator, mixed $value): self
    {
        $validOperator = $this->validateOperator($operator);
        $placeholder = $this->addParam($value);
        $this->add($stage, sprintf(' %s %s %s %s', $keyword, $this->column($field), $validOperator, $placeholder));

        return $this;
    }

    private function columnFilter(Stage $stage, string $keyword, string $field, string $operator, string $other): self
    {
        $validOperator = $this->validateOperator($operator);
        $this->add(
            $stage,
            sprintf(
                ' %s %s %s %s',
                $keyword,
                $this->column($field),
                $validOperator,
                $this->column($other),
            )
        );

        return $this;
    }

    private function exists(Stage $stage, string $keyword, string $subQueryOrTable, ?Closure $conditions): self
    {
        $subQuery = $conditions === null ? $subQueryOrTable : $this->subQuery($subQueryOrTable, $conditions);
        $this->add($stage, " $keyword ($subQuery)");

        return $this;
    }

    public function where(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::Where, 'WHERE', $field, $operator, $value);
    }

    public function andWhere(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::WhereConditions, 'AND', $field, $operator, $value);
    }

    public function orWhere(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::WhereConditions, 'OR', $field, $operator, $value);
    }

    public function whereNot(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::Where, 'WHERE NOT', $field, $operator, $value);
    }

    public function andNotWhere(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::WhereConditions, 'AND NOT', $field, $operator, $value);
    }

    public function orNotWhere(string $field, string $operator, mixed $value): self
    {
        return $this->filter(Stage::WhereConditions, 'OR NOT', $field, $operator, $value);
    }

    public function whereColumn(string $field, string $operator, string $otherField): self
    {
        return $this->columnFilter(Stage::Where, 'WHERE', $field, $operator, $otherField);
    }

    public function andWhereColumn(string $field, string $operator, string $otherField): self
    {
        return $this->columnFilter(Stage::WhereConditions, 'AND', $field, $operator, $otherField);
    }

    public function orWhereColumn(string $field, string $operator, string $otherField): self
    {
        return $this->columnFilter(Stage::WhereConditions, 'OR', $field, $operator, $otherField);
    }

    public function whereIsNull(string $field): self
    {
        $this->add(Stage::Where, ' WHERE ' . $this->column($field) . ' IS NULL');

        return $this;
    }

    public function whereIsNotNull(string $field): self
    {
        $this->add(Stage::Where, ' WHERE ' . $this->column($field) . ' IS NOT NULL');

        return $this;
    }

    public function andIsNullWhere(string $field): self
    {
        $this->add(Stage::WhereConditions, ' AND ' . $this->column($field) . ' IS NULL');

        return $this;
    }

    public function andIsNotNullWhere(string $field): self
    {
        $this->add(Stage::WhereConditions, ' AND ' . $this->column($field) . ' IS NOT NULL');

        return $this;
    }

    public function orIsNullWhere(string $field): self
    {
        $this->add(Stage::WhereConditions, ' OR ' . $this->column($field) . ' IS NULL');

        return $this;
    }

    public function orIsNotNullWhere(string $field): self
    {
        $this->add(Stage::WhereConditions, ' OR ' . $this->column($field) . ' IS NOT NULL');

        return $this;
    }

    public function whereExists(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::Where, 'WHERE EXISTS', $subQueryOrTable, $conditions);
    }

    public function whereNotExists(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::Where, 'WHERE NOT EXISTS', $subQueryOrTable, $conditions);
    }

    public function andExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::WhereConditions, 'AND EXISTS', $subQueryOrTable, $conditions);
    }

    public function andNotExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::WhereConditions, 'AND NOT EXISTS', $subQueryOrTable, $conditions);
    }

    public function orExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::WhereConditions, 'OR EXISTS', $subQueryOrTable, $conditions);
    }

    public function orNotExistsWhere(string $subQueryOrTable, ?Closure $conditions = null): self
    {
        return $this->exists(Stage::WhereConditions, 'OR NOT EXISTS', $subQueryOrTable, $conditions);
    }

    /**
     * @param array $filters for example [
     *      'field1' => 'value1',
     *      'field2' => 'value2',
     * ];
     */
    public function whereMultiFilterEqual(array $filters = []): self
    {
        $isFirst = true;

        foreach ($filters as $field => $value) {
            $isFirst
                ? $this->where(field: $field, operator: '=', value: $value)
                : $this->andWhere(field: $field, operator: '=', value: $value);
            $isFirst = false;
        }
        return $this;
    }

    public function andMultiFilterEqualWhere(array $filters = []): self
    {
        foreach ($filters as $field => $value) {
            $this->andWhere(field: $field, operator: '=', value: $value);
        }
        return $this;
    }

    /**
     * @param array $filters for example [
     *      ['field' => 'field1', 'operator' => '>', 'value' => 'value1'],
     *      ['field' => 'field2', 'operator' => '=', 'value' => 'value2'],
     *      ['field' => 'field2', 'operator' => '<>', 'value' => 'value3'],
     * ];
     */
    public function whereMultiFilter(array $filters = []): self
    {
        $isFirst = true;

        foreach ($filters as $item) {
            $isFirst
                ? $this->where(field: $item['field'], operator: $item['operator'], value: $item['value'])
                : $this->andWhere(field: $item['field'], operator: $item['operator'], value: $item['value']);
            $isFirst = false;
        }
        return $this;
    }

    public function andMultiFilterWhere(array $filters = []): self
    {
        foreach ($filters as $item) {
            $this->andWhere(field: $item['field'], operator: $item['operator'], value: $item['value']);
        }
        return $this;
    }
}
