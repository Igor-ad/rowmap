<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Relations;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Exception\UnknownRelationException;

/** Loads related models with one query per relation */
readonly class RelationLoader
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param object[] $models models of one class
     * @param string[] $paths  for example ['client', 'user.rd']
     */
    public function load(array $models, array $paths): void
    {
        if ($models === []) {
            return;
        }

        foreach ($this->groupPaths($paths) as $name => $nestedPaths) {
            $relation = $models[0]::relations()[$name]
                ?? throw new UnknownRelationException(
                    sprintf(
                        "Unknown relation: '%s'",
                        $name,
                    )
                );

            $related = $this->fetch($relation, $models);
            $this->attach($models, $name, $relation, $related);
            $this->load($related, $nestedPaths);
        }
    }

    /** ['user.rd', 'client'] => ['user' => ['rd'], 'client' => []] */
    private function groupPaths(array $paths): array
    {
        $grouped = [];

        foreach ($paths as $path) {
            [$name, $rest] = explode('.', $path, 2) + [1 => null];
            $grouped[$name] ??= [];

            if ($rest !== null) {
                $grouped[$name][] = $rest;
            }
        }

        return $grouped;
    }

    private function fetch(Relation $relation, array $models): array
    {
        $keys = array_values(array_unique(array_filter(
            array_map(fn(object $model) => $model->{$relation->localKey}, $models),
            fn($key): bool => $key !== null,
        )));

        if ($keys === []) {
            return [];
        }

        $builder = $this->connection->query($relation->modelClass::TABLE)
            ->select()->from()
            ->whereIn($relation->relatedKey, $keys);

        return $this->connection->fetchModels($builder, $relation->modelClass);
    }

    private function attach(array $models, string $name, Relation $relation, array $related): void
    {
        $byKey = [];

        foreach ($related as $item) {
            $byKey[$item->{$relation->relatedKey}][] = $item;
        }

        foreach ($models as $model) {
            $key = $model->{$relation->localKey};
            $found = $key === null ? [] : ($byKey[$key] ?? []);
            $model->{$name} = $relation->many ? new Collection($found) : ($found[0] ?? null);
        }
    }
}
