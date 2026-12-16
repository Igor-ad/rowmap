<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Repository;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Model\ModelInterface;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Autodoctor\Rowmap\Relations\RelationLoader;
use Autodoctor\Rowmap\Exception\ModelNotFoundException;

abstract class Repository
{
    public const PER_PAGE = 15;

    /** Class of the models, set by the child repository */
    protected string $modelClass;

    private array $relations = [];

    public function __construct(
        protected readonly Connection $connection,
    ) {
    }

    /** Returns a copy of the repository that also loads the given relations */
    public function with(string ...$relations): static
    {
        $repository = clone $this;
        $repository->relations = $relations;

        return $repository;
    }

    public function create(ModelInterface $model, string $indexField = 'id'): ModelInterface
    {
        $this->connection->run($this->query()->insert($model->attributesToArray()));

        return $this->getModel($this->connection->lastInsertId(), $indexField);
    }

    /**
     * Saves the models with one query per chunk of rows (500 by default). The models are not loaded back:
     * the ids of the new rows are not known for a batch.
     *
     * @param ModelInterface[] $models
     * @return int the number of inserted rows
     */
    public function createBatch(array $models, int $chunkSize = Connection::DEFAULT_CHUNK_SIZE): int
    {
        return $this->connection->insertBatch(
            $this->modelClass::TABLE,
            array_map(fn(ModelInterface $model): array => $model->attributesToArray(), $models),
            $chunkSize,
        );
    }

    /**
     * Updates the rows of the models by the key (a property of the model, usually the loaded id):
     * every model brings its own values.
     *
     * @param ModelInterface[] $models
     * @return int the number of changed rows
     */
    public function updateBatch(
        array $models,
        string $key = 'id',
        int $chunkSize = Connection::DEFAULT_CHUNK_SIZE,
    ): int {
        return $this->connection->updateBatch(
            $this->modelClass::TABLE,
            array_map(
                fn(ModelInterface $model): array => [$key => $model->{$key}] + $model->attributesToArray(),
                $models,
            ),
            $key,
            $chunkSize,
        );
    }

    public function getModel(int|string $id, string $field = 'id'): ModelInterface
    {
        $builder = $this->query()
            ->select()->from()
            ->whereIn($field, [$id])
            ->limit(1);

        return $this->get($builder)->first()
            ?? throw new ModelNotFoundException(
                sprintf(
                    '%s not found by %s: %s',
                    $this->modelClass,
                    $field,
                    $id,
                )
            );
    }

    public function getAllModels(array|string $fields = '*'): Collection
    {
        return $this->get($this->query()->select($fields)->from());
    }

    public function getModelsByIDs(array $iDs, string $field = 'id', array|string $selectedFields = '*'): Collection
    {
        if ($iDs === []) {
            return new Collection();
        }

        return $this->get($this->query()->select($selectedFields)->from()->whereIn($field, $iDs));
    }

    /** Next page: models with id greater than the last id of the previous page */
    public function paginate(
        int $perPage = self::PER_PAGE,
        ?int $afterId = null,
        array $filters = [],
    ): Collection {
        return $this->page('>', $afterId, 'ASC', $perPage, $filters);
    }

    /** Newest first: models with id less than the last id of the previous page */
    public function paginateReverse(
        int $perPage = self::PER_PAGE,
        ?int $beforeId = null,
        array $filters = [],
    ): Collection {
        return $this->page('<', $beforeId, 'DESC', $perPage, $filters);
    }

    protected function query(): QueryBuilderInterface
    {
        return $this->connection->query($this->modelClass::TABLE);
    }

    /** Runs the query and returns models with the requested relations */
    protected function get(QueryBuilderInterface $builder): Collection
    {
        $models = $this->connection->fetchModels($builder, $this->modelClass);
        (new RelationLoader($this->connection))->load($models, $this->relations);

        return new Collection($models);
    }

    private function page(string $operator, ?int $lastId, string $direction, int $perPage, array $filters): Collection
    {
        $builder = $this->query()->select()->from();

        if ($lastId === null) {
            $builder->whereMultiFilter($filters);
        } else {
            $builder->where('id', $operator, $lastId)->andMultiFilterWhere($filters);
        }

        return $this->get($builder->orderBy('id', $direction)->limit($perPage));
    }
}
