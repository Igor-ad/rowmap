<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Api;

use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Exception\ModelNotFoundException;
use Autodoctor\Rowmap\Exception\QueryBuilderException;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Examples\Repositories\UserRepository;

/**
 * A JSON API for user management (CRUD), built on top of a repository.
 * It knows nothing about HTTP globals, so it can be called from any router and tested without a server.
 */
class UsersEndpoint
{
    private const int DEFAULT_PER_PAGE = 15;
    private const int MAX_PER_PAGE = 100;

    public function __construct(
        private readonly UserRepository $users,
    ) {
    }

    /**
     * @param array<string, mixed> $query query string
     * @param array<string, mixed> $input decoded JSON body
     * @return array{0: int, 1: array<string, mixed>} HTTP status and the body to encode
     */
    public function handle(string $method, string $path, array $query = [], array $input = []): array
    {
        try {
            return $this->route($method, trim($path, '/'), $query, $input);
        } catch (ModelNotFoundException $exception) {
            return [404, ['error' => $exception->getMessage()]];
        } catch (QueryBuilderException $exception) {
            return [400, ['error' => $exception->getMessage()]];
        }
    }

    private function route(string $method, string $path, array $query, array $input): array
    {
        if ($path === 'users') {
            return match ($method) {
                'GET' => $this->list($query),
                'POST' => $this->create($input),
                default => [405, ['error' => 'Method not allowed']],
            };
        }

        if (preg_match('#^users/(\d+)$#', $path, $matches) !== 1) {
            return [404, ['error' => 'Not found']];
        }

        $id = (int) $matches[1];

        return match ($method) {
            'GET' => $this->show($id, $query),
            'PATCH' => $this->update($id, $input),
            'DELETE' => $this->delete($id),
            default => [405, ['error' => 'Method not allowed']],
        };
    }

    /** GET /users?after=30&perPage=20&sort=-id&with=posts */
    private function list(array $query): array
    {
        $perPage = max(1, min(self::MAX_PER_PAGE, (int) ($query['perPage'] ?? self::DEFAULT_PER_PAGE)));
        $afterId = isset($query['after']) ? (int) $query['after'] : null;

        $direction = match ($query['sort'] ?? 'id') {
            'id' => SortDirection::Asc,
            '-id' => SortDirection::Desc,
            default => null,
        };

        if ($direction === null) {
            return [400, ['error' => 'sort must be id or -id']];
        }

        $page = $this->withRelations($query)->getPage($perPage, $afterId, direction: $direction);

        return [200, $page->jsonSerialize()];
    }

    /** GET /users/5?with=posts.author */
    private function show(int $id, array $query): array
    {
        return [200, ['data' => $this->withRelations($query)->getModel($id)]];
    }

    /** POST /users */
    private function create(array $input): array
    {
        if (!$this->isFilled($input, 'name') || !$this->isFilled($input, 'password')) {
            return [422, ['error' => 'name and password are required']];
        }

        $user = new User();
        $user->name = $input['name'];
        $user->password = password_hash($input['password'], PASSWORD_DEFAULT);

        return [201, ['data' => $this->users->create($user)]];
    }

    /** PATCH /users/5 */
    private function update(int $id, array $input): array
    {
        $this->users->getModel($id);

        if (!$this->isFilled($input, 'name')) {
            return [422, ['error' => 'name is required']];
        }

        $this->users->rename($id, $input['name']);

        return [200, ['data' => $this->users->getModel($id)]];
    }

    /** DELETE /users/5 */
    private function delete(int $id): array
    {
        $this->users->getModel($id);
        $this->users->deleteByIds([$id]);

        return [204, []];
    }

    /** "with=posts,posts.author" in the query string. An unknown name ends in a 400 answer */
    private function withRelations(array $query): UserRepository
    {
        $names = array_filter(explode(',', (string) ($query['with'] ?? '')));

        return $this->users->with(...$names);
    }

    private function isFilled(array $input, string $key): bool
    {
        return is_string($input[$key] ?? null) && trim($input[$key]) !== '';
    }
}
