<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

trait Filter
{
    protected function filter(string $field, string $operator = '', mixed $value = null): self
    {
        $validOperator = $this->validateOperator($operator);
        $placeholder = $this->addParam($value);
        $this->sql .= sprintf(' %s %s %s', $this->column($field), $validOperator, $placeholder);

        return $this;
    }

    public function where(string $field, string $operator, mixed $value): self
    {
        $this->sql .= ' WHERE';
        $this->filter(field: $field, operator: $operator, value: $value);

        return $this;
    }

    public function andWhere(string $field, string $operator, mixed $value): self
    {
        $this->sql .= ' AND';
        $this->filter(field: $field, operator: $operator, value: $value);

        return $this;
    }

    public function orWhere(string $field, string $operator, mixed $value): self
    {
        $this->sql .= ' OR';
        $this->filter(field: $field, operator: $operator, value: $value);

        return $this;
    }

    public function whereNot(string $field, string $operator, mixed $value): self
    {
        $this->sql .= ' WHERE NOT';
        $this->filter(field: $field, operator: $operator, value: $value);

        return $this;
    }

    public function andNotWhere(string $field, string $operator, mixed $value): self
    {
        $this->sql .= ' AND NOT';
        $this->filter(field: $field, operator: $operator, value: $value);

        return $this;
    }

    public function whereIsNull(string $field): self
    {
        $this->sql .= ' WHERE ' . $this->column($field) . ' IS NULL';

        return $this;
    }

    public function whereIsNotNull(string $field): self
    {
        $this->sql .= ' WHERE ' . $this->column($field) . ' IS NOT NULL';

        return $this;
    }

    public function andIsNullWhere(string $field): self
    {
        $this->sql .= ' AND ' . $this->column($field) . ' IS NULL';

        return $this;
    }

    public function andIsNotNullWhere(string $field): self
    {
        $this->sql .= ' AND ' . $this->column($field) . ' IS NOT NULL';

        return $this;
    }


    public function whereExists(string $subQuery): self
    {
        $this->sql .= " WHERE EXISTS ($subQuery)";

        return $this;
    }

    public function whereNotExists(string $subQuery): self
    {
        $this->sql .= " WHERE NOT EXISTS ($subQuery)";

        return $this;
    }

    /**
     * @param array $filters for example [
     *      'field1' => 'value1',
     *      'field2' => 'value2',
     * ];
     */
    public function whereMultiFilterEqual(array $filters = []): self
    {
        $keyword = ' WHERE';

        foreach ($filters as $field => $value) {
            $this->sql .= $keyword;
            $this->filter(field: $field, operator: '=', value: $value);
            $keyword = ' AND';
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
        $keyword = ' WHERE';

        foreach ($filters as $filter) {
            $this->sql .= $keyword;
            $this->filter(field: $filter['field'], operator: $filter['operator'], value: $filter['value']);
            $keyword = ' AND';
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
