<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Repository\Repository;

/** Typical queries of an API project, each method shows one kind of query */
class UserRepository extends Repository
{
    protected string $modelClass = User::class;

    /** One model or null: the first of a selection */
    public function findByName(string $name): ?User
    {
        $builder = $this->query()
            ->select()->from()
            ->where('name', '=', $name)
            ->limit(1);

        return $this->get($builder)->first();
    }

    /** A check without loading models */
    public function existsByName(string $name): bool
    {
        $builder = $this->query()
            ->selectCount()->from()
            ->where('name', '=', $name);

        return (int) $this->connection->fetchValue($builder) > 0;
    }

    /** A selection by a list of values */
    public function getByNames(array $names): Collection
    {
        if ($names === []) {
            return new Collection();
        }

        return $this->get($this->query()->select()->from()->whereIn('name', $names)->orderBy('id'));
    }

    /** Conditions joined with OR */
    public function findByNameOrId(string $name, int $id): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->where('name', '=', $name)
            ->orWhere('id', '=', $id)
            ->orderBy('id');

        return $this->get($builder);
    }

    /**
     * A search that returns only the requested fields of the models: ['id', 'name'], with an alias
     * ['name AS title'] or a raw list 'id, UPPER(name) AS shout'. The other properties of the models stay unset
     * and are not in the JSON. If relations are loaded, select the keys they are built on.
     */
    public function searchByName(string $part, int $limit = 10, array|string $fields = '*'): Collection
    {
        $builder = $this->query()
            ->select($fields)->from()
            ->whereLike('name', '%' . $part . '%')
            ->orderBy('name')
            ->limit($limit);

        return $this->get($builder);
    }

    /** A subquery: users that have no posts. The subquery is raw SQL, do not put user input there */
    public function getWithoutPosts(): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereNotExists('SELECT 1 FROM posts WHERE posts.userId = users.id')
            ->orderBy('id');

        return $this->get($builder);
    }

    /** A join: only the listed columns are filled in the models */
    public function getAuthorsOfPost(string $title): Collection
    {
        $builder = $this->query()
            ->select(['id', 'name'])->from()
            ->join('posts', 'userId', '=', 'id')
            ->where('posts.title', '=', $title);

        return $this->get($builder);
    }

    /**
     * Grouping with a condition on the groups: arrays instead of models.
     *
     * @return array<int, array{id: int|string, name: string, postCount: int|string}>
     */
    public function getPostCounts(int $minimum = 1): array
    {
        $builder = $this->query()
            ->select('users.id, users.name, COUNT(posts.id) AS postCount')->from()
            ->join('posts', 'userId', '=', 'id')
            ->groupBy('id')
            ->havingCount('id', '>=', $minimum)
            ->orderBy('id');

        return $this->connection->fetchAssoc($builder);
    }

    /** An update, returns the number of changed rows */
    public function rename(int $id, string $name): int
    {
        $builder = $this->query()
            ->update(['name' => $name])
            ->where('id', '=', $id);

        return $this->connection->execute($builder);
    }

    /** A delete by a list of values, returns the number of removed rows */
    public function deleteByIds(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        $builder = $this->query()
            ->delete()
            ->whereIn('id', $ids);

        return $this->connection->execute($builder);
    }
}
