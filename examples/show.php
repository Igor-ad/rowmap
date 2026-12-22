<?php

/**
 * Prints users with their posts and the authors of the posts.
 * Reads the servers from MYSQL_* and PGSQL_* variables, without them it uses a SQLite database in memory.
 * On a server it keeps the tables that are there (the tests leave some) and creates the missing ones with
 * the rows of ExampleData. The name of the database must end with _test.
 */

declare(strict_types=1);

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Examples\Database\ExampleSeeder;
use Autodoctor\Rowmap\Examples\Repositories\UserRepository;

require __DIR__ . '/../vendor/autoload.php';

$databases = [];

foreach (['MYSQL', 'PGSQL'] as $prefix) {
    $dsn = (string) getenv("{$prefix}_DSN");

    if ($dsn === '') {
        continue;
    }

    if (preg_match('/dbname=\w*_test(;|$)/', $dsn) !== 1) {
        throw new RuntimeException(
            sprintf(
                'The database name in %s_DSN must end with _test',
                $prefix,
            )
        );
    }

    $pdo = new PDO($dsn, (string) getenv("{$prefix}_USER"), (string) getenv("{$prefix}_PASSWORD"));
    ExampleSchema::create($pdo);

    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        ExampleSeeder::seed(new Connection($pdo));
    }

    $databases[$prefix] = $pdo;
}

if ($databases === []) {
    $pdo = new PDO('sqlite::memory:');
    ExampleSchema::create($pdo);
    ExampleSeeder::seed(new Connection($pdo));
    $databases['SQLITE'] = $pdo;
}

foreach ($databases as $name => $pdo) {
    $users = (new UserRepository(new Connection($pdo)))->with('posts.author')->getPage(10)->items;

    echo $name, PHP_EOL, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
}
