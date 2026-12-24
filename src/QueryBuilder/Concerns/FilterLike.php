<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;

trait FilterLike
{
    private function like(string $field, string $pattern): string
    {
        return ' ' . $this->column($field) . ' LIKE ' . $this->addParam($pattern);
    }

    private function notLike(string $field, string $pattern): string
    {
        return ' ' . $this->column($field) . ' NOT LIKE ' . $this->addParam($pattern);
    }

    public function whereLike(string $field, string $pattern): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->like($field, $pattern));

        return $this;
    }

    public function whereNotLike(string $field, string $pattern): self
    {
        $this->add(Stage::Where, ' WHERE' . $this->notLike($field, $pattern));

        return $this;
    }

    public function andLikeWhere(string $field, string $pattern): self
    {
        $this->add(Stage::WhereConditions, ' AND' . $this->like($field, $pattern));

        return $this;
    }

    public function andNotLikeWhere(string $field, string $pattern): self
    {
        $this->add(Stage::WhereConditions, ' AND' . $this->notLike($field, $pattern));

        return $this;
    }

    public function orLikeWhere(string $field, string $pattern): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->like($field, $pattern));

        return $this;
    }

    public function orNotLikeWhere(string $field, string $pattern): self
    {
        $this->add(Stage::WhereConditions, ' OR' . $this->notLike($field, $pattern));

        return $this;
    }
}
