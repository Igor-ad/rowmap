<?php

/**
 * Runs the users API on the built-in server, the data lives in a SQLite file in the temporary directory:
 *
 *   php -S 127.0.0.1:8000 examples/api.php
 *
 *   curl "http://127.0.0.1:8000/users?perPage=2&with=posts"
 *   curl -X POST http://127.0.0.1:8000/users -d '{"name":"Dan","password":"secret"}'
 */

declare(strict_types=1);

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Examples\Api\UsersEndpoint;
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Examples\Database\ExampleSeeder;
use Autodoctor\Rowmap\Examples\Repositories\UserRepository;

require __DIR__ . '/../vendor/autoload.php';

$pdo = new PDO('sqlite:' . sys_get_temp_dir() . '/rowmap-example.sqlite');
$connection = new Connection($pdo);

ExampleSchema::create($pdo);

if ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    ExampleSeeder::seed($connection);
}

$endpoint = new UsersEndpoint(new UserRepository($connection));
$input = json_decode((string) file_get_contents('php://input'), true);

[$status, $body] = $endpoint->handle(
    $_SERVER['REQUEST_METHOD'],
    (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    $_GET,
    is_array($input) ? $input : [],
);

http_response_code($status);
header('Content-Type: application/json');
echo $status === 204 ? '' : json_encode($body, JSON_PRETTY_PRINT);
