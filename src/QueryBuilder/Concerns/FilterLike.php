<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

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
        $this->sql .= ' WHERE' . $this->like($field, $pattern);

        return $this;
    }

    public function whereNotLike(string $field, string $pattern): self
    {
        $this->sql .= ' WHERE' . $this->notLike($field, $pattern);

        return $this;
    }

    public function andLikeWhere(string $field, string $pattern): self
    {
        $this->sql .= ' AND' . $this->like($field, $pattern);

        return $this;
    }

    public function andNotLikeWhere(string $field, string $pattern): self
    {
        $this->sql .= ' AND' . $this->notLike($field, $pattern);

        return $this;
    }

    public function orLikeWhere(string $field, string $pattern): self
    {
        $this->sql .= ' OR' . $this->like($field, $pattern);

        return $this;
    }
}
