<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Operation;
use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Select
{
    public function select(array|string $fields = '*'): self
    {
        $fieldsString = $this->getFieldsString($fields);
        $this->addOperation(Operation::Select, "SELECT $fieldsString");

        return $this;
    }

    public function selectDistinct(array|string $fields = '*'): self
    {
        $fieldsString = $this->getFieldsString($fields);
        $this->addOperation(Operation::Select, "SELECT DISTINCT $fieldsString");

        return $this;
    }

    public function selectJoin(string $joinTable, string $field): self
    {
        $fieldString = $this->mergeFieldAndAliasIntoString($field, $joinTable);
        $this->add(Stage::Columns, ", $fieldString");

        return $this;
    }

    public function from(): self
    {
        $this->add(Stage::From, ' FROM ' . $this->quoteTable($this->table, $this->alias));

        return $this;
    }

    private function getFieldsString(array|string $fields): string
    {
        return (is_array($fields))
            ? implode(', ', $this->fieldsIteration($fields))
            : $fields;
    }

    private function fieldsIteration(array $fields): array
    {
        return array_map(
            fn($field): string => $this->mergeFieldAndAliasIntoString($field),
            $fields
        );
    }

    private function mergeFieldAndAliasIntoString(string $field, ?string $joinTable = null): string
    {
        $fieldString = $this->getFieldString($field);
        $aliasString = $this->getAliasOfFieldString($field);
        $column = $this->column($fieldString, $joinTable);

        return is_null($aliasString)
            ? $column
            : $column . ' AS ' . $this->quote($aliasString);
    }

    private function getFieldString(string $field): string
    {
        $fieldString = stristr($field, ' AS ', true);

        return ($fieldString === false) ? $field : trim($fieldString);
    }

    private function getAliasOfFieldString(string $field): ?string
    {
        $aliasString = stristr($field, ' AS ');

        if ($aliasString === false) {
            return null;
        }
        return str_ireplace([' AS ', ' '], '', $aliasString);
    }
}
