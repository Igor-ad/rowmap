<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Concerns;

use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use PDO;
use PDOStatement;

trait FetchesRows
{
    private const int MAX_PARAMS_IN_LIST = 5000;

    abstract public function run(QueryBuilderInterface $builder): PDOStatement;

    abstract public function query(string $table, string $sql = ''): QueryBuilderInterface;

    /**
     * @return object[]
     */
    public function fetchModels(QueryBuilderInterface $builder, string $modelClass): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_CLASS, $modelClass);
    }

    /**
     * The models whose column has one of the values. A long list goes in several queries: databases limit
     * the number of params of one query.
     *
     * @return object[]
     */
    public function fetchModelsIn(
        string $table,
        string $column,
        array $values,
        string $modelClass,
        array|string $fields = '*',
    ): array {
        $chunks = array_chunk(array_values(array_unique($values)), self::MAX_PARAMS_IN_LIST);
        $models = array_map(
            fn(array $chunk): array => $this->fetchModels(
                $this->query($table)->select($fields)->from()->whereIn($column, $chunk),
                $modelClass,
            ),
            $chunks,
        );

        return array_merge(...$models);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAssoc(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return object[]
     */
    public function fetchObjects(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_OBJ);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchOne(QueryBuilderInterface $builder): ?array
    {
        return $this->run($builder)->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function fetchValue(QueryBuilderInterface $builder): mixed
    {
        $value = $this->run($builder)->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * @return array<int, mixed> the first column of every row: [1, 2, 3]
     */
    public function fetchColumn(QueryBuilderInterface $builder): array
    {
        return $this->run($builder)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return array<int|string, mixed> exactly two columns: the key and the value [id => name]
     */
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
