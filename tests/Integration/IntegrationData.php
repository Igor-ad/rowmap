<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

/** Rows of the integration tables, the keys are the names of the columns. Only Anna has posts */
class IntegrationData
{
    public const array USERS = [
        ['name' => 'Anna', 'password' => 'x', 'age' => 30],
        ['name' => 'Boris', 'password' => 'x', 'age' => 20, 'parentId' => 1],
        ['name' => 'Clara', 'password' => 'x', 'age' => 20],
    ];

    public const array POSTS = [
        ['userId' => 1, 'title' => 'first'],
        ['userId' => 1, 'title' => 'second'],
    ];
}
