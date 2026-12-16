<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Relations;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Exception\UnknownRelationException;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;
use Autodoctor\Rowmap\Relations\RelationLoader;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RelationLoaderTest extends DatabaseTestCase
{
    private static function users(): array
    {
        return [
            1 => ['id' => 1, 'name' => 'Anna'],
            2 => ['id' => 2, 'name' => 'Boris'],
            3 => ['id' => 3, 'name' => 'Clara'],
        ];
    }

    private static function post(int $id, int $userId, string $title, array $extra = []): array
    {
        return ['id' => $id, 'userId' => $userId, 'title' => $title] + $extra;
    }

    public static function relationsOfUsers(): array
    {
        $users = self::users();
        $first = self::post(1, 1, 'first');
        $second = self::post(2, 1, 'second');
        $third = self::post(3, 2, 'third');
        $authored = fn(array $post, int $author) => $post + ['author' => $users[$author]];

        return [
            'no relations' => [[], [$users[1], $users[2], $users[3]]],
            'one relation' => [['posts'], [
                $users[1] + ['posts' => [$first, $second]],
                $users[2] + ['posts' => [$third]],
                $users[3] + ['posts' => []],
            ]],
            'nested relation' => [['posts.author'], [
                $users[1] + ['posts' => [$authored($first, 1), $authored($second, 1)]],
                $users[2] + ['posts' => [$authored($third, 2)]],
                $users[3] + ['posts' => []],
            ]],
            'relation and its nested one together' => [['posts', 'posts.author'], [
                $users[1] + ['posts' => [$authored($first, 1), $authored($second, 1)]],
                $users[2] + ['posts' => [$authored($third, 2)]],
                $users[3] + ['posts' => []],
            ]],
            'the same relation twice' => [['posts', 'posts'], [
                $users[1] + ['posts' => [$first, $second]],
                $users[2] + ['posts' => [$third]],
                $users[3] + ['posts' => []],
            ]],
            'three levels' => [['posts.author.posts'], [
                $users[1] + ['posts' => [
                    $first + ['author' => $users[1] + ['posts' => [$first, $second]]],
                    $second + ['author' => $users[1] + ['posts' => [$first, $second]]],
                ]],
                $users[2] + ['posts' => [$third + ['author' => $users[2] + ['posts' => [$third]]]]],
                $users[3] + ['posts' => []],
            ]],
        ];
    }

    public static function oneToOneAndManyToMany(): array
    {
        $anna = ['id' => 1, 'name' => 'Anna'];
        $boris = ['id' => 2, 'name' => 'Boris'];
        $clara = ['id' => 3, 'name' => 'Clara'];
        $admin = ['id' => 1, 'title' => 'admin'];
        $editor = ['id' => 2, 'title' => 'editor'];
        $link = fn(int $id, int $userId, array $role) => [
            'id' => $id, 'userId' => $userId, 'roleId' => $role['id'], 'role' => $role,
        ];

        return [
            'one to one' => [['profile'], [
                $anna + ['profile' => ['id' => 1, 'userId' => 1, 'bio' => 'Likes PHP']],
                $boris + ['profile' => ['id' => 2, 'userId' => 2, 'bio' => 'Likes SQL']],
                $clara + ['profile' => null],
            ]],
            'one to one and back' => [['profile.user'], [
                $anna + ['profile' => ['id' => 1, 'userId' => 1, 'bio' => 'Likes PHP', 'user' => $anna]],
                $boris + ['profile' => ['id' => 2, 'userId' => 2, 'bio' => 'Likes SQL', 'user' => $boris]],
                $clara + ['profile' => null],
            ]],
            'many to many through the table of links' => [['userRoles.role'], [
                $anna + ['userRoles' => [$link(1, 1, $admin), $link(2, 1, $editor)]],
                $boris + ['userRoles' => [$link(3, 2, $editor)]],
                $clara + ['userRoles' => []],
            ]],
            'all kinds together' => [['posts', 'profile', 'userRoles.role'], [
                $anna + [
                    'posts' => [
                        ['id' => 1, 'userId' => 1, 'title' => 'first'],
                        ['id' => 2, 'userId' => 1, 'title' => 'second'],
                    ],
                    'profile' => ['id' => 1, 'userId' => 1, 'bio' => 'Likes PHP'],
                    'userRoles' => [$link(1, 1, $admin), $link(2, 1, $editor)],
                ],
                $boris + [
                    'posts' => [['id' => 3, 'userId' => 2, 'title' => 'third']],
                    'profile' => ['id' => 2, 'userId' => 2, 'bio' => 'Likes SQL'],
                    'userRoles' => [$link(3, 2, $editor)],
                ],
                $clara + ['posts' => [], 'profile' => null, 'userRoles' => []],
            ]],
        ];
    }

    #[DataProvider('oneToOneAndManyToMany')]
    public function testLoadsOneToOneAndManyToManyRelations(array $paths, array $expected): void
    {
        $users = $this->users->with(...$paths)->getAllModels();

        $this->assertEquals($expected, json_decode(json_encode($users), true));
    }

    public function testOneToOneIsAModelOrNullAndNotACollection(): void
    {
        [$anna, , $clara] = $this->users->with('profile')->getAllModels()->all();

        $this->assertSame('Likes PHP', $anna->profile->bio);
        $this->assertNull($clara->profile);
    }

    #[DataProvider('relationsOfUsers')]
    public function testLoadsRelationsOfUsers(array $paths, array $expected): void
    {
        $users = $this->users->with(...$paths)->getAllModels();

        $this->assertEquals($expected, json_decode(json_encode($users), true));
    }

    public static function relationsOfPosts(): array
    {
        $anna = ['id' => 1, 'name' => 'Anna'];

        return [
            'author of every post' => [['author'], [
                ['id' => 1, 'userId' => 1, 'title' => 'first', 'author' => $anna],
                ['id' => 2, 'userId' => 1, 'title' => 'second', 'author' => $anna],
                ['id' => 3, 'userId' => 2, 'title' => 'third', 'author' => ['id' => 2, 'name' => 'Boris']],
                ['id' => 4, 'userId' => 9, 'title' => 'orphan', 'author' => null],
            ]],
            'no relations' => [[], [
                ['id' => 1, 'userId' => 1, 'title' => 'first'],
                ['id' => 2, 'userId' => 1, 'title' => 'second'],
                ['id' => 3, 'userId' => 2, 'title' => 'third'],
                ['id' => 4, 'userId' => 9, 'title' => 'orphan'],
            ]],
        ];
    }

    #[DataProvider('relationsOfPosts')]
    public function testMissingRelatedModelIsNull(array $paths, array $expected): void
    {
        $posts = $this->posts->with(...$paths)->getAllModels();

        $this->assertEquals($expected, json_decode(json_encode($posts), true));
    }

    public function testModelsWithTheSameKeyShareOneRelatedModel(): void
    {
        [$first, $second] = $this->posts->with('author')->getAllModels()->all();

        $this->assertSame($first->author, $second->author);
    }

    public function testHasManyIsAlwaysACollectionAndHasOneIsAModelOrNull(): void
    {
        $user = $this->users->with('posts')->getModel(3);
        $post = $this->posts->with('author')->getModel(4);

        $this->assertTrue($user->posts->isEmpty());
        $this->assertNull($post->author);
    }

    public static function unknownRelations(): array
    {
        return [
            'unknown' => [['nope'], 'nope'],
            'unknown nested' => [['posts.nope'], 'nope'],
            'unknown on the third level' => [['posts.author.nope'], 'nope'],
            'known and unknown' => [['posts', 'nope'], 'nope'],
            'empty name' => [[''], ''],
        ];
    }

    #[DataProvider('unknownRelations')]
    public function testUnknownRelationThrows(array $paths, string $name): void
    {
        $this->expectException(UnknownRelationException::class);
        $this->expectExceptionMessage("Unknown relation: '$name'");

        $this->users->with(...$paths)->getAllModels();
    }

    public function testModelWithoutKeysGetsNoRelatedModels(): void
    {
        $post = new class extends Model {
            public ?int $userId = null;
            public ?User $author;

            public static function relations(): array
            {
                return ['author' => new Relation(User::class, 'userId')];
            }
        };

        (new RelationLoader(new Connection($this->pdo)))->load([$post], ['author']);

        $this->assertNull($post->author);
    }

    public function testNoModelsNeedNoQueries(): void
    {
        $this->pdo->exec('DROP TABLE users');

        (new RelationLoader($this->connection))->load([], ['posts']);

        $this->addToAssertionCount(1);
    }
}
