<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Repository;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Model\ModelInterface;
use Autodoctor\Rowmap\Pagination\Page;
use Autodoctor\Rowmap\Pagination\Paginator;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Autodoctor\Rowmap\Relations\RelationLoader;
use Autodoctor\Rowmap\Exception\ModelNotFoundException;
use Throwable;

abstract class Repository
{
    public const int PER_PAGE = 15;

    protected string $modelClass;

    private array $relations = [];

    public function __construct(
        protected readonly Connection $connection,
    ) {
    }

    public function with(string ...$relations): static
    {
        $repository = clone $this;
        $repository->relations = array_values(array_unique([...$this->relations, ...$relations]));

        return $repository;
    }

    public function create(ModelInterface $model, ?string $indexField = null): ModelInterface
    {
        $indexField ??= $this->modelClass::KEY;
        $attributes = $model->attributesToArray();
        $this->connection->run($this->query()->insert($attributes));

        return $this->getModel($attributes[$indexField] ?? $this->connection->lastInsertId(), $indexField);
    }

    /**
     * @param ModelInterface[] $models
     * @throws Throwable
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
     * @param ModelInterface[] $models
     * @throws Throwable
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
                    '%s not found by %s: %s.',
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

        return $this->withRelations($this->connection->fetchModelsIn(
            $this->modelClass::TABLE,
            $field,
            $iDs,
            $this->modelClass,
            $selectedFields,
        ));
    }

    public function getPage(
        int $perPage = self::PER_PAGE,
        int|string|null $afterId = null,
        int|string|null $beforeId = null,
        array $filters = [],
        bool $withBounds = false,
        SortDirection $direction = SortDirection::Asc,
    ): Page {
        $paginator = new Paginator($this->connection, $this->modelClass, $this->withRelations(...));

        return $paginator->page($perPage, $afterId, $beforeId, $filters, $withBounds, $direction);
    }

    protected function query(): QueryBuilderInterface
    {
        return $this->connection->query($this->modelClass::TABLE);
    }

    /**
     * @return Collection<ModelInterface>
     */
    protected function get(QueryBuilderInterface $builder): Collection
    {
        return $this->withRelations($this->connection->fetchModels($builder, $this->modelClass));
    }

    /**
     * @return Collection<ModelInterface>
     */
    private function withRelations(array $models): Collection
    {
        new RelationLoader($this->connection)->load($models, $this->relations);

        return new Collection($models);
    }
}
