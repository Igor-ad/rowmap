<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Examples\Models\Post;
use Autodoctor\Rowmap\Repository\Repository;

/** Typical queries of an API project, each method shows one kind of query */
class PostRepository extends Repository
{
    protected string $modelClass = Post::class;

    /** A selection by one condition */
    public function getByUser(int $userId): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->where('userId', '=', $userId)
            ->orderBy('id');

        return $this->get($builder);
    }

    /** The same with authors: relations can be requested inside a method */
    public function getByUserWithAuthor(int $userId): Collection
    {
        return $this->with('author')->getByUser($userId);
    }

    /** A selection by a list of values */
    public function getByUsers(array $userIds): Collection
    {
        if ($userIds === []) {
            return new Collection();
        }
        $builder = $this->query()
            ->select()
            ->from()
            ->whereIn('userId', $userIds)
            ->orderBy('id');

        return $this->get($builder);
    }

    /** The newest models: order and limit */
    public function latest(int $limit = 5): Collection
    {
        $builder = $this->query()
            ->select()
            ->from()
            ->orderBy('id', 'desc')
            ->limit($limit);

        return $this->get($builder);
    }

    /** A range */
    public function getBetweenIds(int $from, int $to): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereBetween('id', $from, $to)
            ->orderBy('id');

        return $this->get($builder);
    }

    /** A negation together with a check for NULL */
    public function getNotByUser(int $userId): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereNot('userId', '=', $userId)
            ->andIsNotNullWhere('userId')
            ->orderBy('id');

        return $this->get($builder);
    }

    /** An aggregate: a single value instead of models */
    public function countByUser(int $userId): int
    {
        $builder = $this->query()
            ->selectCount()->from()
            ->where('userId', '=', $userId);

        return (int) $this->connection->fetchValue($builder);
    }

    /**
     * Grouping: arrays instead of models.
     *
     * @return array<int, array{userId: int|string, total: int|string}>
     */
    public function countByEveryUser(): array
    {
        $builder = $this->query()
            ->select('userId, COUNT(*) AS total')->from()
            ->groupBy('userId')
            ->orderBy('userId');

        return $this->connection->fetchAssoc($builder);
    }

    /** An update, returns the number of changed rows */
    public function updateTitle(int $id, string $title): int
    {
        $builder = $this->query()
            ->update(['title' => $title])
            ->where('id', '=', $id);

        return $this->connection->execute($builder);
    }

    /** A delete, returns the number of removed rows */
    public function deleteByUser(int $userId): int
    {
        $builder = $this->query()
            ->delete()
            ->where('userId', '=', $userId);

        return $this->connection->execute($builder);
    }
}
