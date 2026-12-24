<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder\SQLite;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Concerns\UpsertOnConflict;
use Autodoctor\Rowmap\QueryBuilder\Operation;
use Autodoctor\Rowmap\QueryBuilder\Stage;

class QueryBuilder extends BaseQueryBuilder implements SqliteQueryBuilderInterface
{
    use UpsertOnConflict;

    /** SQLite is the only dialect with an index hint in DELETE */
    protected function clausesOf(Operation $operation): array
    {
        return $operation === Operation::Delete
            ? [...parent::clausesOf($operation), Stage::Hints]
            : parent::clausesOf($operation);
    }

    /** Joins raw SQL expressions with ||. Do not pass user input here. */
    public function concat(array $expressions, ?string $alias = null): self
    {
        $this->assertNotEmpty($expressions, 'concat');
        $this->add(
            Stage::Columns,
            ', ' . implode(' || ', $expressions) . ($alias === null ? '' : ' AS ' . $this->quote($alias)),
        );

        return $this;
    }

    public function indexedBy(string $indexName): self
    {
        $this->add(Stage::Hints, ' INDEXED BY ' . $this->quote($indexName));

        return $this;
    }

    public function notIndexed(): self
    {
        $this->add(Stage::Hints, ' NOT INDEXED');

        return $this;
    }
}
