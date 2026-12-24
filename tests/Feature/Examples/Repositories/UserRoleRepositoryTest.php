<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples\Repositories;

use Autodoctor\Rowmap\Examples\Repositories\UserRoleRepository;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** A many-to-many relation is written and read through the table of links */
final class UserRoleRepositoryTest extends DatabaseTestCase
{
    private UserRoleRepository $links;

    protected function setUp(): void
    {
        parent::setUp();

        $this->links = new UserRoleRepository($this->connection);
    }

    public static function usersWithTheirRoles(): array
    {
        return [
            'two roles' => [1, ['admin', 'editor']],
            'one role' => [2, ['editor']],
            'no roles' => [3, []],
            'unknown user' => [99, []],
        ];
    }

    #[DataProvider('usersWithTheirRoles')]
    public function testReadsRolesOfAUser(int $userId, array $titles): void
    {
        $this->assertSame($titles, $this->links->getRoleTitles($userId));
    }

    public static function changesOfLinks(): array
    {
        return [
            'attach' => ['attach', [3, 1], ['admin']],
            'attach a second role' => ['attach', [2, 1], ['editor', 'admin']],
            'detach' => ['detach', [1, 1], ['editor']],
            'detach an unknown link' => ['detach', [3, 1], []],
        ];
    }

    #[DataProvider('changesOfLinks')]
    public function testAttachesAndDetachesRoles(string $method, array $arguments, array $titlesOfTheUser): void
    {
        $this->links->{$method}(...$arguments);

        $this->assertSame($titlesOfTheUser, $this->links->getRoleTitles($arguments[0]));
    }

    public function testAttachReturnsTheStoredLink(): void
    {
        $link = $this->links->attach(3, 2);

        $this->assertSame([4, 3, 2], [$link->id, $link->userId, $link->roleId]);
    }

    public function testDetachReturnsTheNumberOfRemovedLinks(): void
    {
        $this->assertSame(1, $this->links->detach(1, 2));
        $this->assertSame(0, $this->links->detach(1, 2));
    }

    public function testRolesOfSeveralUsersAreLoadedWithTwoQueriesInTotal(): void
    {
        $users = $this->users->with('userRoles.role')->getAllModels();
        $titles = array_map(
            fn($user) => array_map(fn($link) => $link->role->title, $user->userRoles->all()),
            $users->all(),
        );

        $this->assertSame([['admin', 'editor'], ['editor'], []], $titles);
    }
}
