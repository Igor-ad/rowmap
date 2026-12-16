<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Database;

use Autodoctor\Rowmap\Database\Connection;

/** Fills the example tables with the rows of ExampleData, with the query builder of the package */
class ExampleSeeder
{
    public static function seed(Connection $connection): void
    {
        $tables = [
            'users' => ExampleData::USERS,
            'posts' => ExampleData::POSTS,
            'profiles' => ExampleData::PROFILES,
            'roles' => ExampleData::ROLES,
            'user_roles' => ExampleData::USER_ROLES,
        ];

        foreach ($tables as $table => $rows) {
            foreach ($rows as $row) {
                $connection->run($connection->query($table)->insert($row));
            }
        }
    }
}
