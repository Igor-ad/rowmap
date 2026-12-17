<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\Concerns;

use Autodoctor\Rowmap\QueryBuilder\Stage;

trait Insert
{
    public function insert(array $params): self
    {
        $this->assertNotEmpty($params, 'insert');
        $fieldsString = $this->getStringOfFieldsToInsert($params);
        $paramsString = implode(', ', array_map(fn($value): string => $this->addParam($value), $params));
        $this->add(
            Stage::Operation,
            'INSERT INTO ' . $this->quote($this->table) . ' (' . $fieldsString . ')' . " VALUES ($paramsString)",
        );

        return $this;
    }

    /**
     * One INSERT with many rows: INSERT INTO t (a, b) VALUES (:param1, :param2), (:param3, :param4).
     * The columns are taken from the first row, the other rows must have the same ones in any order.
     */
    public function insertBatch(array $rows): self
    {
        $this->assertNotEmpty($rows, 'insertBatch');
        $rows = array_values($rows);
        $fields = is_array($rows[0]) ? array_keys($rows[0]) : [];
        $this->assertNotEmpty($fields, 'insertBatch');

        $tuples = array_map(
            fn($row): string => '(' . implode(', ', array_map(
                fn($value): string => $this->addParam($value),
                $this->valuesOfRow($row, $fields, 'insertBatch'),
            )) . ')',
            $rows,
        );
        $this->add(
            Stage::Operation,
            'INSERT INTO ' . $this->quote($this->table)
            . ' (' . implode(', ', array_map(fn($field) => $this->quote($field), $fields)) . ')'
            . ' VALUES ' . implode(', ', $tuples),
        );

        return $this;
    }

    private function getStringOfFieldsToInsert(array $params): string
    {
        return implode(', ', array_map(
            fn($field, $param) => $this->quote($field),
            array_keys($params),
            array_values($params)
        ));
    }
}
