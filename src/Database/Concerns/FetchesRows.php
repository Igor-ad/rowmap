<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Concerns;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use PDO;
use PDOStatement;

/** Reads query results in the most used PDO fetch modes */
trait FetchesRows
{
    abstract public function run(QueryBuilderInterface $builder): PDOStatement;

    /** @return object[] */
    public function fetchModels(QueryBuilderInterface $builder, string $modelClass): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_CLASS, $modelClass);
    }

    /** @return array<int, array<string, mixed>> the rows as arrays */
    public function fetchAssoc(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return object[] the rows as plain stdClass objects, no model is needed */
    public function fetchObjects(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_OBJ);
    }

    /** @return array<string, mixed>|null the first row, or null when there is none */
    public function fetchOne(QueryBuilderInterface $builder): ?array
    {
        return $this->run($builder)->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** The first column of the first row: COUNT(*), MAX(id), ... Null when there is no row. */
    public function fetchValue(QueryBuilderInterface $builder): mixed
    {
        $value = $this->run($builder)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** @return array<int, mixed> the first column of every row: [1, 2, 3] */
    public function fetchColumn(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<int|string, mixed> the first column as the key, the second as the value: [id => name] */
    public function fetchKeyPair(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * The rows grouped by the first column, which is not repeated in the rows:
     * [userId => [['title' => ...], ...]].
     *
     * @return array<int|string, array<int, array<string, mixed>>>
     */
    public function fetchGrouped(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    }
}
