<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Examples\Models\Post;
use Autodoctor\Rowmap\Repository\Repository;

class PostRepository extends Repository
{
    protected string $modelClass = Post::class;

    public function getByUser(int $userId): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->where('userId', '=', $userId)
            ->orderBy('id');

        return $this->get($builder);
    }

    public function getByUserWithAuthor(int $userId): Collection
    {
        return $this->with('author')->getByUser($userId);
    }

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

    public function latest(int $limit = 5): Collection
    {
        $builder = $this->query()
            ->select()
            ->from()
            ->orderBy('id', 'desc')
            ->limit($limit);

        return $this->get($builder);
    }

    public function getBetweenIds(int $from, int $to): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereBetween('id', $from, $to)
            ->orderBy('id');

        return $this->get($builder);
    }

    public function getNotByUser(int $userId): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereNot('userId', '=', $userId)
            ->andIsNotNullWhere('userId')
            ->orderBy('id');

        return $this->get($builder);
    }

    public function countByUser(int $userId): int
    {
        $builder = $this->query()
            ->selectCount()->from()
            ->where('userId', '=', $userId);

        return (int) $this->connection->fetchValue($builder);
    }

    /**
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

    public function updateTitle(int $id, string $title): int
    {
        $builder = $this->query()
            ->update(['title' => $title])
            ->where('id', '=', $id);

        return $this->connection->execute($builder);
    }

    public function deleteByUser(int $userId): int
    {
        $builder = $this->query()
            ->delete()
            ->where('userId', '=', $userId);

        return $this->connection->execute($builder);
    }
}
