<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;

trait FilterBetween
{
    private function between(Stage $stage, string $keyword, string $field, bool $negated, mixed $from, mixed $to): self
    {
        $fromPlaceholder = $this->addParam($from);
        $toPlaceholder = $this->addParam($to);
        $this->add($stage, sprintf(
            ' %s %s%s BETWEEN %s AND %s',
            $keyword,
            $this->column($field),
            $negated ? ' NOT' : '',
            $fromPlaceholder,
            $toPlaceholder,
        ));

        return $this;
    }

    public function whereBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::Where, 'WHERE', $field, false, $from, $to);
    }

    public function whereNotBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::Where, 'WHERE', $field, true, $from, $to);
    }

    public function andBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::WhereConditions, 'AND', $field, false, $from, $to);
    }

    public function andNotBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::WhereConditions, 'AND', $field, true, $from, $to);
    }

    public function orBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::WhereConditions, 'OR', $field, false, $from, $to);
    }

    public function orNotBetween(string $field, mixed $from, mixed $to): self
    {
        return $this->between(Stage::WhereConditions, 'OR', $field, true, $from, $to);
    }
}
