<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Repository;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Model\ModelInterface;
use Autodoctor\Rowmap\Pagination\Page;
use Autodoctor\Rowmap\Pagination\Paginator;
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
        ?string $key = null,
        int $chunkSize = Connection::DEFAULT_CHUNK_SIZE,
    ): int {
        $key ??= $this->modelClass::KEY;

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

    public function getModel(int|string $id, ?string $field = null): ModelInterface
    {
        $field ??= $this->modelClass::KEY;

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

    public function getModelsByIDs(array $iDs, ?string $field = null, array|string $selectedFields = '*'): Collection
    {
        if ($iDs === []) {
            return new Collection();
        }

        $field ??= $this->modelClass::KEY;

        return $this->get($this->query()->select($selectedFields)->from()->whereIn($field, $iDs));
    }

    /** Next page: models with id greater than the last id of the previous page */
    public function paginate(
        int $perPage = self::PER_PAGE,
        int|string|null $afterId = null,
        array $filters = [],
    ): Collection {
        return $this->page('>', $afterId, 'ASC', $perPage, $filters);
    }

    /** Newest first: models with id less than the last id of the previous page */
    public function paginateReverse(
        int $perPage = self::PER_PAGE,
        int|string|null $beforeId = null,
        array $filters = [],
    ): Collection {
        return $this->page('<', $beforeId, 'DESC', $perPage, $filters);
    }

    /**
     * A page with the data about it (Page): by id forward or, with $beforeId, backward, in ascending order of id.
     * With $withBounds the meta also has the smallest and the greatest key of the rows (two cheap queries).
     * See paginate() and paginateReverse() for a plain collection.
     */
    public function getPage(
        int $perPage = self::PER_PAGE,
        int|string|null $afterId = null,
        int|string|null $beforeId = null,
        array $filters = [],
        bool $withBounds = false,
    ): Page {
        $paginator = new Paginator($this->connection, $this->modelClass, $this->withRelations(...));

        return $paginator->page($perPage, $afterId, $beforeId, $filters, $withBounds);
    }

    protected function query(): QueryBuilderInterface
    {
        return $this->connection->query($this->modelClass::TABLE);
    }

    /** Runs the query and returns models with the requested relations */
    protected function get(QueryBuilderInterface $builder): Collection
    {
        return $this->withRelations($this->connection->fetchModels($builder, $this->modelClass));
    }

    private function withRelations(array $models): Collection
    {
        (new RelationLoader($this->connection))->load($models, $this->relations);

        return new Collection($models);
    }

    private function page(
        string $operator,
        int|string|null $lastId,
        string $direction,
        int $perPage,
        array $filters,
    ): Collection
    {
        $builder = $this->query()->select()->from();

        if ($lastId === null) {
            $builder->whereMultiFilter($filters);
        } else {
            $builder->where($this->modelClass::KEY, $operator, $lastId)->andMultiFilterWhere($filters);
        }

        return $this->get($builder->orderBy($this->modelClass::KEY, $direction)->limit($perPage));
    }
}
