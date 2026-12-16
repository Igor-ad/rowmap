<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Models;

use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;

/**
 * The table of links of a many to many relation: a user has many roles, a role belongs to many users.
 * It is a model like any other, so each side is a plain relation to it.
 */
class UserRole extends Model
{
    public const TABLE = 'user_roles';

    protected array $fillable = ['userId', 'roleId'];

    public int $id;
    public int $userId;
    public int $roleId;
    public ?User $user;
    public ?Role $role;

    public static function relations(): array
    {
        return [
            'user' => new Relation(User::class, 'userId'),
            'role' => new Relation(Role::class, 'roleId'),
        ];
    }
}
