<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Update
{
    public function update(array $params): self
    {
        $this->assertNotEmpty($params, 'update');
        $paramsString = $this->getUpdateParamsString($params);
        $this->add(Stage::Operation, 'UPDATE ' . $this->quote($this->table) . ' SET ' . $paramsString);

        return $this;
    }

    /**
     * One UPDATE that gives every row its own values, found by the key column:
     * UPDATE t SET a = CASE id WHEN :param1 THEN :param2 ... ELSE a END WHERE id IN (...).
     * Works the same in every database. It is a complete query: no conditions are added after it.
     */
    public function updateBatch(array $rows, string $key = 'id'): self
    {
        $this->assertNotEmpty($rows, 'updateBatch');
        $rows = array_values($rows);
        $fields = is_array($rows[0]) ? array_keys($rows[0]) : [];
        $columns = array_values(array_filter($fields, fn($field): bool => $field !== $key));

        if (!in_array($key, $fields, true) || $columns === []) {
            throw new InvalidQueryException(
                sprintf(
                    "updateBatch() needs rows with the key column '%s' and at least one more column.",
                    $key,
                )
            );
        }

        $values = array_map(fn($row): array => $this->valuesOfRow($row, $fields, 'updateBatch'), $rows);
        $keyIndex = array_search($key, $fields, true);
        $keys = array_column($values, $keyIndex);

        $assignments = array_map(
            fn(string $column): string => $this->quote($column) . ' = CASE ' . $this->quote($key)
                . implode('', array_map(
                    fn($rowValues): string => ' WHEN ' . $this->addParam($rowValues[$keyIndex])
                        . ' THEN ' . $this->addParam($rowValues[array_search($column, $fields, true)]),
                    $values,
                ))
                . ' ELSE ' . $this->quote($column) . ' END',
            $columns,
        );
        $keyParams = implode(', ', array_map(fn($value): string => $this->addParam($value), $keys));

        $this->add(
            Stage::Operation,
            'UPDATE ' . $this->quote($this->table) . ' SET ' . implode(', ', $assignments)
            . ' WHERE ' . $this->quote($key) . ' IN (' . $keyParams . ')',
        );

        return $this;
    }

    private function getUpdateParamsString(array $params): string
    {
        return implode(', ', array_map(
            fn($field, $value) => $this->quote($field) . ' = ' . $this->addParam($value),
            array_keys($params),
            array_values($params)
        ));
    }
}
