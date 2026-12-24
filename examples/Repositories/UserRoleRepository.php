<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Repositories;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Examples\Models\UserRole;
use Autodoctor\Rowmap\Repository\Repository;

/**
 * The repository of the links of a many-to-many relation. Reading the roles of users needs no repository
 * (`$users->with('userRoles.role')`), the repository is for writing the links and for the queries by them.
 */
class UserRoleRepository extends Repository
{
    protected string $modelClass = UserRole::class;

    public function attach(int $userId, int $roleId): UserRole
    {
        $link = new UserRole();
        $link->userId = $userId;
        $link->roleId = $roleId;

        return $this->create($link);
    }

    /** Returns the number of removed links */
    public function detach(int $userId, int $roleId): int
    {
        $builder = $this->query()
            ->delete()
            ->where('userId', '=', $userId)
            ->andWhere('roleId', '=', $roleId);

        return $this->connection->execute($builder);
    }

    /** The links of a user, every one with its role */
    public function getByUser(int $userId): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->where('userId', '=', $userId)
            ->orderBy('id');

        return $this->with('role')->get($builder);
    }

    /** @return string[] */
    public function getRoleTitles(int $userId): array
    {
        return array_map(fn(UserRole $link): string => $link->role->title, $this->getByUser($userId)->all());
    }
}
