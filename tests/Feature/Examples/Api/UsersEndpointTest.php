<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples\Api;

use Autodoctor\Rowmap\Examples\Api\UsersEndpoint;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Requests go through the endpoint, answers are compared as JSON: hidden passwords must stay hidden */
final class UsersEndpointTest extends DatabaseTestCase
{
    private function call(string $method, string $path, array $query = [], array $input = []): array
    {
        [$status, $body] = (new UsersEndpoint($this->users))->handle($method, $path, $query, $input);

        return [$status, json_decode(json_encode($body), true)];
    }

    public static function requests(): array
    {
        $anna = ['id' => 1, 'name' => 'Anna'];
        $boris = ['id' => 2, 'name' => 'Boris'];
        $clara = ['id' => 3, 'name' => 'Clara'];
        $required = ['error' => 'name and password are required'];
        $notFound = fn(int $id) => ['error' => User::class . ' not found by id: ' . $id . '.'];
        $list = fn(array $users, int $perPage, bool $hasNext = false, bool $hasPrevious = false) => [
            'data' => $users,
            'meta' => [
                'perPage' => $perPage,
                'count' => count($users),
                'firstId' => $users[0]['id'] ?? null,
                'lastId' => $users === [] ? null : $users[count($users) - 1]['id'],
                'hasNext' => $hasNext,
                'hasPrevious' => $hasPrevious,
                'minId' => null,
                'maxId' => null,
            ],
        ];

        return [
            'list' => ['GET', '/users', [], [], 200, $list([$anna, $boris, $clara], 15)],
            'list, page size' => ['GET', '/users', ['perPage' => '2'], [], 200, $list([$anna, $boris], 2, true)],
            'list, next page' => [
                'GET', '/users', ['perPage' => '2', 'after' => '2'], [], 200, $list([$clara], 2, false, true),
            ],
            'list, newest first' => [
                'GET', '/users', ['perPage' => '2', 'sort' => '-id'], [], 200, $list([$clara, $boris], 2, true),
            ],
            'list, newest first, next page' => [
                'GET', '/users', ['perPage' => '2', 'sort' => '-id', 'after' => '2'], [], 200,
                $list([$anna], 2, false, true),
            ],
            'list, unknown sort' => [
                'GET', '/users', ['sort' => 'name'], [], 400, ['error' => 'sort must be id or -id'],
            ],
            'list, page size below the minimum' => [
                'GET', '/users', ['perPage' => '0'], [], 200, $list([$anna], 1, true),
            ],
            'list, page size above the maximum' => [
                'GET', '/users', ['perPage' => '1000'], [], 200, $list([$anna, $boris, $clara], 100),
            ],
            'list, nothing after the last' => [
                'GET', '/users', ['after' => '3'], [], 200, $list([], 15, false, true),
            ],
            'list, with relations' => [
                'GET', '/users', ['perPage' => '1', 'with' => 'posts'], [], 200,
                $list([
                    $anna + ['posts' => [
                        ['id' => 1, 'userId' => 1, 'title' => 'first'],
                        ['id' => 2, 'userId' => 1, 'title' => 'second'],
                    ]],
                ], 1, true),
            ],
            'list, unknown relation' => [
                'GET', '/users', ['with' => 'nope'], [], 400, ['error' => "Unknown relation: 'nope'."],
            ],
            'show' => ['GET', '/users/2', [], [], 200, ['data' => $boris]],
            'show, with nested relations' => [
                'GET', '/users/2', ['with' => 'posts.author'], [], 200,
                ['data' => $boris + ['posts' => [['id' => 3, 'userId' => 2, 'title' => 'third', 'author' => $boris]]]],
            ],
            'show, trailing slash' => ['GET', '/users/2/', [], [], 200, ['data' => $boris]],
            'show, unknown user' => ['GET', '/users/99', [], [], 404, $notFound(99)],
            'show, not a number' => ['GET', '/users/abc', [], [], 404, ['error' => 'Not found']],
            'unknown path' => ['GET', '/posts', [], [], 404, ['error' => 'Not found']],
            'create' => [
                'POST', '/users', [], ['name' => 'Dan', 'password' => 'secret'], 201,
                ['data' => ['id' => 4, 'name' => 'Dan']],
            ],
            'create, without a name' => [
                'POST', '/users', [], ['password' => 'secret'], 422, $required,
            ],
            'create, blank name' => [
                'POST', '/users', [], ['name' => '  ', 'password' => 'x'], 422, $required,
            ],
            'create, name is not a string' => [
                'POST', '/users', [], ['name' => ['a'], 'password' => 'x'], 422, $required,
            ],
            'create, without a password' => [
                'POST', '/users', [], ['name' => 'Dan'], 422, $required,
            ],
            'update' => ['PATCH', '/users/2', [], ['name' => 'Bob'], 200, ['data' => ['id' => 2, 'name' => 'Bob']]],
            'update, unknown user' => ['PATCH', '/users/99', [], ['name' => 'Bob'], 404, $notFound(99)],
            'update, blank name' => ['PATCH', '/users/2', [], ['name' => ''], 422, ['error' => 'name is required']],
            'delete' => ['DELETE', '/users/3', [], [], 204, []],
            'delete, unknown user' => ['DELETE', '/users/99', [], [], 404, $notFound(99)],
            'method not allowed on the list' => ['DELETE', '/users', [], [], 405, ['error' => 'Method not allowed']],
            'method not allowed on a user' => ['PUT', '/users/1', [], [], 405, ['error' => 'Method not allowed']],
        ];
    }

    #[DataProvider('requests')]
    public function testAnswersTheRequest(
        string $method,
        string $path,
        array $query,
        array $input,
        int $status,
        array $body,
    ): void {
        $this->assertSame([$status, $body], $this->call($method, $path, $query, $input));
    }

    public function testCreatedUserIsStoredWithAHashedPassword(): void
    {
        $this->call('POST', '/users', input: ['name' => 'Dan', 'password' => 'secret']);

        $hash = $this->pdo->query('SELECT password FROM users WHERE id = 4')->fetchColumn();

        $this->assertNotSame('secret', $hash);
        $this->assertTrue(password_verify('secret', $hash));
    }

    public static function changes(): array
    {
        return [
            'create' => ['POST', '/users', ['name' => 'Dan', 'password' => 'x'], ['Anna', 'Boris', 'Clara', 'Dan']],
            'update' => ['PATCH', '/users/1', ['name' => 'Ann'], ['Ann', 'Boris', 'Clara']],
            'delete' => ['DELETE', '/users/1', [], ['Boris', 'Clara']],
            'rejected create' => ['POST', '/users', ['name' => ''], ['Anna', 'Boris', 'Clara']],
            'unknown update' => ['PATCH', '/users/99', ['name' => 'x'], ['Anna', 'Boris', 'Clara']],
        ];
    }

    #[DataProvider('changes')]
    public function testChangesTheTableOnlyWhenTheRequestIsAccepted(
        string $method,
        string $path,
        array $input,
        array $namesAfter,
    ): void {
        $this->call($method, $path, input: $input);

        $this->assertSame($namesAfter, $this->users->getAllModels()->pluck('name'));
    }
}
