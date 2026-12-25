<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Pagination;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;

/**
 * Pages by the key of the model (Model::KEY, id by default) in the keyset way: the cursor is a border, the row with
 * that key may not exist any more.
 * "After" and "before" follow the direction of the list, a page before a cursor is turned over after the query.
 */
readonly class Paginator
{
    /**
     * @param Closure(array): Collection $loadRelations
     */
    public function __construct(
        private Connection $connection,
        private string $modelClass,
        private Closure $loadRelations,
    ) {
    }

    public function page(
        int $perPage,
        int|string|null $afterId = null,
        int|string|null $beforeId = null,
        array $filters = [],
        bool $withBounds = false,
        SortDirection $direction = SortDirection::Asc,
    ): Page {
        $this->guardRequest($perPage, $afterId, $beforeId);

        $backward = $beforeId !== null;
        [$models, $hasMore] = $this->window(
            $backward ? $direction->before() : $direction->after(),
            $backward ? $beforeId : $afterId,
            $direction->reverseIf($backward),
            $perPage,
            $filters,
            $backward,
        );

        $key = $this->modelClass::KEY;
        $items = ($this->loadRelations)($models);
        $firstId = $items->first()?->$key;
        $lastId = $items->last()?->$key;

        [$minimumId, $maximumId] = $withBounds ? $this->bounds($filters) : [null, null];

        return new Page(
            $items,
            Meta::forItems(
                $items,
                $key,
                $perPage,
                $backward ? $this->existsBeyond($direction->after(), $lastId, $beforeId, $filters) : $hasMore,
                $backward ? $hasMore : $this->existsBeyond($direction->before(), $firstId, $afterId, $filters),
                $minimumId,
                $maximumId,
            ),
        );
    }

    private function guardRequest(int $perPage, int|string|null $afterId, int|string|null $beforeId): void
    {
        if ($perPage < 1) {
            throw new InvalidQueryException('The page size must be at least 1.');
        }

        if ($afterId !== null && $beforeId !== null) {
            throw new InvalidQueryException('A page is requested after an id or before an id, not both.');
        }
    }

    /**
     * @return array{0: array, 1: bool}
     */
    private function window(
        string $operator,
        int|string|null $cursor,
        SortDirection $order,
        int $perPage,
        array $filters,
        bool $backward,
    ): array {
        $models = $this->fetch($operator, $cursor, $order, $perPage, $filters);
        $hasMore = count($models) > $perPage;
        $models = array_slice($models, 0, $perPage);

        return [$backward ? array_reverse($models) : $models, $hasMore];
    }

    /** @return array{int|string|null, int|string|null} */
    private function bounds(array $filters): array
    {
        $key = $this->modelClass::KEY;
        $builder = $this->query()->selectMin($key, 'minimum')->selectMax($key, 'maximum')->from();
        $this->addConditions($builder, '>', null, $filters);
        $row = $this->connection->fetchAssoc($builder)[0];

        return [$row['minimum'], $row['maximum']];
    }

    /** One row more than the page: it tells whether there is another page */
    private function fetch(
        string $operator,
        int|string|null $id,
        SortDirection $order,
        int $perPage,
        array $filters,
    ): array {
        $builder = $this->query()->select()->from();
        $this->addConditions($builder, $operator, $id, $filters);
        $builder->orderBy($this->modelClass::KEY, $order->value)->limit($perPage + 1);

        return $this->connection->fetchModels($builder, $this->modelClass);
    }

    /**
     * Whether a row beyond the page exists: the operator says on which side of the edge. An empty
     * page has no edge, then the cursor itself is the border and a row with its key counts too. Without a cursor the
     * page starts at the very beginning or end, so nothing is beyond it.
     */
    private function existsBeyond(
        string $operator,
        int|string|null $edge,
        int|string|null $cursor,
        array $filters,
    ): bool {
        if ($cursor === null) {
            return false;
        }

        $builder = $this->query()->select([$this->modelClass::KEY])->from();
        $edge === null
            ? $this->addConditions($builder, $operator . '=', $cursor, $filters)
            : $this->addConditions($builder, $operator, $edge, $filters);

        return $this->connection->fetchValue($builder->limit(1)) !== null;
    }

    private function addConditions(
        QueryBuilderInterface $builder,
        string $operator,
        int|string|null $id,
        array $filters,
    ): void {
        if ($id === null) {
            $builder->whereMultiFilter($filters);

            return;
        }

        $builder->where($this->modelClass::KEY, $operator, $id)->andMultiFilterWhere($filters);
    }

    private function query(): QueryBuilderInterface
    {
        return $this->connection->query($this->modelClass::TABLE);
    }
}
