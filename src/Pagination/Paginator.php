<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Pagination;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;

/**
 * Pages by the key of the model (Model::KEY, id by default) in the keyset way: the cursor is a border, the row with
 * that key may not exist any more. "After" and "before" follow the direction of the list, a page before a cursor is
 * turned over after the query.
 */
readonly class Paginator
{
    /** @param Closure(array): Collection $loadRelations adds the relations of the repository to the models */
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
        string $direction = 'ASC',
    ): Page {
        if ($perPage < 1) {
            throw new InvalidQueryException('The page size must be at least 1.');
        }

        if ($afterId !== null && $beforeId !== null) {
            throw new InvalidQueryException('A page is requested after an id or before an id, not both.');
        }

        $descending = match (strtoupper($direction)) {
            'ASC' => false,
            'DESC' => true,
            default => throw new InvalidQueryException(sprintf("Unknown sort direction: '%s'.", $direction)),
        };
        [$after, $before] = $descending ? ['<', '>'] : ['>', '<'];
        $backward = $beforeId !== null;
        $cursor = $backward ? $beforeId : $afterId;
        $models = $this->fetch(
            $backward ? $before : $after,
            $cursor,
            $descending !== $backward ? 'DESC' : 'ASC',
            $perPage,
            $filters,
        );
        $hasMore = count($models) > $perPage;
        $models = array_slice($models, 0, $perPage);
        $backward && $models = array_reverse($models);

        $key = $this->modelClass::KEY;
        $firstId = $models === [] ? null : $models[0]->{$key};
        $lastId = $models === [] ? null : $models[array_key_last($models)]->{$key};

        $hasPrevious = $backward ? $hasMore : $this->existsBeyond($before, $firstId, $afterId, $filters);
        $hasNext = $backward ? $this->existsBeyond($after, $lastId, $beforeId, $filters) : $hasMore;

        return new Page(
            ($this->loadRelations)($models),
            new Meta(
                $perPage,
                count($models),
                $firstId,
                $lastId,
                $hasNext,
                $hasPrevious,
                $withBounds ? $this->bound('selectMin', $filters) : null,
                $withBounds ? $this->bound('selectMax', $filters) : null,
            ),
        );
    }

    /** The smallest or the greatest key of the rows that match the filters, null when there are none */
    private function bound(string $aggregate, array $filters): int|string|null
    {
        $builder = $this->query()->$aggregate($this->modelClass::KEY)->from();
        $this->addConditions($builder, '>', null, $filters);

        return $this->connection->fetchValue($builder);
    }

    /** One row more than the page: it tells whether there is another page */
    private function fetch(
        string $operator,
        int|string|null $id,
        string $order,
        int $perPage,
        array $filters,
    ): array {
        $builder = $this->query()->select()->from();
        $this->addConditions($builder, $operator, $id, $filters);
        $builder->orderBy($this->modelClass::KEY, $order)->limit($perPage + 1);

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
    ): bool
    {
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
    ): void
    {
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
