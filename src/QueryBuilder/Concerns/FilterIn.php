<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;

trait FilterIn
{
    private function filterIn(string $field, array $params): string
    {
        $paramsString = $this->getFilterInParamsString($params);

        return ' ' . $this->column($field) . ' IN (' . $paramsString . ')';
    }

    private function filterNotIn(string $field, array $params): string
    {
        $paramsString = $this->getFilterInParamsString($params);

        return ' ' . $this->column($field) . ' NOT IN (' . $paramsString . ')';
    }

    private function getFilterInParamsString(array $params): string
    {
        $this->assertNotEmpty($params, 'whereIn');

        return implode(', ', array_map(fn($value): string => $this->addParam($value), $params));
    }

    public function whereIn(string $field, array $params): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->filterIn(field: $field, params: $params));

        return $this;
    }

    public function whereNotIn(string $field, array $params): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->filterNotIn(field: $field, params: $params));

        return $this;
    }

    public function andInWhere(string $field, array $params): self
    {
        $this->add(Stage::WhereConditions, ' AND' . $this->filterIn(field: $field, params: $params));

        return $this;
    }

    public function andNotInWhere(string $field, array $params): self
    {
        $this->add(Stage::WhereConditions, ' AND' . $this->filterNotIn(field: $field, params: $params));

        return $this;
    }

    public function orInWhere(string $field, array $params): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->filterIn(field: $field, params: $params));

        return $this;
    }

    public function orNotInWhere(string $field, array $params): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->filterNotIn(field: $field, params: $params));

        return $this;
    }
}
