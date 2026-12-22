<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Database;

/**
 * The one to one and the many to many relations are the profiles and the roles of the users.
 */
class ExampleData
{
    public const array USERS = [
        ['id' => 1, 'name' => 'Anna', 'password' => 'secret'],
        ['id' => 2, 'name' => 'Boris', 'password' => 'secret'],
        ['id' => 3, 'name' => 'Clara', 'password' => 'secret'],
    ];

    public const array POSTS = [
        ['id' => 1, 'userId' => 1, 'title' => 'first'],
        ['id' => 2, 'userId' => 1, 'title' => 'second'],
        ['id' => 3, 'userId' => 2, 'title' => 'third'],
        ['id' => 4, 'userId' => 9, 'title' => 'orphan'],
    ];

    public const array PROFILES = [
        ['id' => 1, 'userId' => 1, 'bio' => 'Likes PHP'],
        ['id' => 2, 'userId' => 2, 'bio' => 'Likes SQL'],
    ];

    public const array ROLES = [
        ['id' => 1, 'title' => 'admin'],
        ['id' => 2, 'title' => 'editor'],
    ];

    public const array USER_ROLES = [
        ['id' => 1, 'userId' => 1, 'roleId' => 1],
        ['id' => 2, 'userId' => 1, 'roleId' => 2],
        ['id' => 3, 'userId' => 2, 'roleId' => 2],
    ];
}
