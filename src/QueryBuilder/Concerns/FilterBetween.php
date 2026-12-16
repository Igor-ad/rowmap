<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

trait FilterBetween
{
    private function between(mixed $from, mixed $to): self
    {
        $fromPlaceholder = $this->addParam($from);
        $toPlaceholder = $this->addParam($to);
        $this->sql .= " BETWEEN $fromPlaceholder AND $toPlaceholder";

        return $this;
    }

    public function whereBetween(string $field, mixed $from, mixed $to): self
    {
        $this->sql .= ' WHERE ' . $this->column($field);
        $this->between($from, $to);

        return $this;
    }

    public function whereNotBetween(string $field, mixed $from, mixed $to): self
    {
        $this->sql .= ' WHERE ' . $this->column($field) . ' NOT';
        $this->between($from, $to);

        return $this;
    }

    public function andBetween(string $field, mixed $from, mixed $to): self
    {
        $this->sql .= ' AND ' . $this->column($field);
        $this->between($from, $to);

        return $this;
    }

    public function andNotBetween(string $field, mixed $from, mixed $to): self
    {
        $this->sql .= ' AND ' . $this->column($field) . ' NOT';
        $this->between($from, $to);

        return $this;
    }

    public function orBetween(string $field, mixed $from, mixed $to): self
    {
        $this->sql .= ' OR ' . $this->column($field);
        $this->between($from, $to);

        return $this;
    }
}
