<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Examples\Database\ExampleSeeder;
use Autodoctor\Rowmap\Examples\Repositories\PostRepository;
use Autodoctor\Rowmap\Examples\Repositories\UserRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * SQLite in memory with the tables and rows of the examples: ExampleSchema, ExampleData.
 * Users: 1 Anna (posts 1, 2), 2 Boris (post 3), 3 Clara (no posts). Post 4 belongs to a missing user 9.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;
    protected Connection $connection;
    protected UserRepository $users;
    protected PostRepository $posts;

    protected function setUp(): void
    {
        $pdo = $this->pdo = new PDO('sqlite::memory:');
        $connection = $this->connection = new Connection($pdo);
        ExampleSchema::create($pdo);
        ExampleSeeder::seed($connection);

        $this->users = new UserRepository($connection);
        $this->posts = new PostRepository($connection);
    }

    protected static function userRows(int $from, int $to): array
    {
        return array_map(
            fn(int $id): array => ['id' => $id, 'name' => "User $id", 'password' => 'x'],
            range($from, $to),
        );
    }
}
