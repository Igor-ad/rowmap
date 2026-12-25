<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Stage;
use Closure;

trait FilterIn
{
    private function filterIn(string $field, array|string $params, ?Closure $select): string
    {
        $paramsString = $this->inList($params, $select);

        return ' ' . $this->column($field) . ' IN (' . $paramsString . ')';
    }

    private function filterNotIn(string $field, array|string $params, ?Closure $select): string
    {
        $paramsString = $this->inList($params, $select);

        return ' ' . $this->column($field) . ' NOT IN (' . $paramsString . ')';
    }

    private function inList(array|string $params, ?Closure $select): string
    {
        if (is_string($params) && $select !== null) {
            return $this->selectingSubQuery($params, $select);
        }

        if (is_array($params) && $select === null) {
            return $this->getFilterInParamsString($params);
        }

        throw new InvalidQueryException('A list condition takes either values or a table with a closure.');
    }

    private function getFilterInParamsString(array $params): string
    {
        $this->assertNotEmpty($params, 'whereIn');

        return implode(', ', array_map(fn($value): string => $this->addParam($value), $params));
    }

    public function whereIn(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->filterIn(field: $field, params: $params, select: $select));

        return $this;
    }

    public function whereNotIn(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->filterNotIn(field: $field, params: $params, select: $select));

        return $this;
    }

    public function andInWhere(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(Stage::WhereConditions, ' AND' . $this->filterIn(field: $field, params: $params, select: $select));

        return $this;
    }

    public function andNotInWhere(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(
            Stage::WhereConditions,
            ' AND' . $this->filterNotIn(field: $field, params: $params, select: $select),
        );

        return $this;
    }

    public function orInWhere(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->filterIn(field: $field, params: $params, select: $select));

        return $this;
    }

    public function orNotInWhere(string $field, array|string $params, ?Closure $select = null): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->filterNotIn(field: $field, params: $params, select: $select));

        return $this;
    }
}
