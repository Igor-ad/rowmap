<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Repository;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Exception\ModelNotFoundException;
use Autodoctor\Rowmap\Examples\Models\Post;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;
use LogicException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

final class RepositoryTest extends DatabaseTestCase
{
    public static function modelsById(): array
    {
        return [
            'first' => [1, 'id', 'Anna'],
            'second' => [2, 'id', 'Boris'],
            'id as a string' => ['3', 'id', 'Clara'],
            'by other field' => ['Boris', 'name', 'Boris'],
        ];
    }

    #[DataProvider('modelsById')]
    public function testGetsOneModel(int|string $id, string $field, string $name): void
    {
        $user = $this->users->getModel($id, $field);

        $this->assertInstanceOf(User::class, $user);
        $this->assertSame($name, $user->name);
    }

    public static function missingModels(): array
    {
        return [
            'unknown id' => [100, 'id', 'id: 100'],
            'zero' => [0, 'id', 'id: 0'],
            'unknown name' => ['Nobody', 'name', 'name: Nobody'],
        ];
    }

    #[DataProvider('missingModels')]
    public function testMissingModelThrows(int|string $id, string $field, string $message): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage(User::class . ' not found by ' . $message);

        $this->users->getModel($id, $field);
    }

    public static function modelsByIds(): array
    {
        return [
            'several' => [[1, 2], 'id', ['Anna', 'Boris']],
            'one' => [[3], 'id', ['Clara']],
            'order does not matter' => [[3, 1], 'id', ['Anna', 'Clara']],
            'unknown ids are skipped' => [[1, 99], 'id', ['Anna']],
            'only unknown ids' => [[98, 99], 'id', []],
            'nothing is requested' => [[], 'id', []],
            'by other field' => [['Anna', 'Clara'], 'name', ['Anna', 'Clara']],
            'duplicates' => [[1, 1], 'id', ['Anna']],
        ];
    }

    #[DataProvider('modelsByIds')]
    public function testGetsModelsByList(array $ids, string $field, array $names): void
    {
        $found = $this->users->getModelsByIDs($ids, $field)->pluck('name');
        sort($found);

        $this->assertSame($names, $found);
    }

    public static function selectedFields(): array
    {
        return [
            'all columns' => ['*', '[{"id":1,"name":"Anna"},{"id":2,"name":"Boris"},{"id":3,"name":"Clara"}]'],
            'listed columns' => [['id'], '[{"id":1},{"id":2},{"id":3}]'],
            'alias' => [['name AS title'], '[{"title":"Anna"},{"title":"Boris"},{"title":"Clara"}]'],
            'raw expression' => [
                'id, id * 10 AS tenfold',
                '[{"id":1,"tenfold":10},{"id":2,"tenfold":20},{"id":3,"tenfold":30}]',
            ],
        ];
    }

    #[DataProvider('selectedFields')]
    public function testGetsAllModelsWithSelectedFields(array|string $fields, string $json): void
    {
        $this->assertSame($json, json_encode($this->users->getAllModels($fields)));
    }

    public static function forwardPages(): array
    {
        return [
            'first page' => [2, null, [], [1, 2]],
            'next page' => [2, 2, [], [3, 4]],
            'last page is shorter' => [3, 2, [], [3, 4]],
            'after the last' => [5, 4, [], []],
            'one by one' => [1, 1, [], [2]],
            'all at once' => [100, null, [], [1, 2, 3, 4]],
            'filtered by title' => [5, null, [['field' => 'title', 'operator' => '=', 'value' => 'first']], [1]],
            'filtered by user' => [5, null, [['field' => 'userId', 'operator' => '>', 'value' => 1]], [3, 4]],
            'two filters' => [5, null, [
                ['field' => 'userId', 'operator' => '=', 'value' => 1],
                ['field' => 'id', 'operator' => '>', 'value' => 1],
            ], [2]],
            'filter after a page' => [5, 1, [['field' => 'userId', 'operator' => '=', 'value' => 1]], [2]],
            'filter without matches' => [5, null, [['field' => 'title', 'operator' => '=', 'value' => 'none']], []],
        ];
    }

    #[DataProvider('forwardPages')]
    public function testPaginatesForward(int $perPage, ?int $afterId, array $filters, array $ids): void
    {
        $this->assertSame($ids, $this->posts->getPage($perPage, $afterId, filters: $filters)->items->pluck('id'));
    }

    public static function backwardPages(): array
    {
        return [
            'newest first' => [2, null, [], [4, 3]],
            'next page' => [2, 3, [], [2, 1]],
            'after the oldest' => [2, 1, [], []],
            'all at once' => [100, null, [], [4, 3, 2, 1]],
            'filtered' => [5, null, [['field' => 'userId', 'operator' => '<', 'value' => 3]], [3, 2, 1]],
        ];
    }

    #[DataProvider('backwardPages')]
    public function testPaginatesBackward(int $perPage, ?int $beforeId, array $filters, array $ids): void
    {
        $page = $this->posts->getPage($perPage, $beforeId, filters: $filters, direction: SortDirection::Desc);

        $this->assertSame($ids, $page->items->pluck('id'));
    }

    public function testDefaultPageSize(): void
    {
        for ($number = 5; $number <= 30; $number++) {
            $this->pdo->exec("INSERT INTO posts VALUES ($number, 1, 'p$number')");
        }

        $this->assertCount($this->posts::PER_PAGE, $this->posts->getPage()->items);
        $this->assertCount($this->posts::PER_PAGE, $this->posts->getPage(direction: SortDirection::Desc)->items);
    }

    public static function newPosts(): array
    {
        return [
            'plain' => [['userId' => 2, 'title' => 'new']],
            'quotes in a value' => [['userId' => 1, 'title' => "it's \"quoted\""]],
            'sql in a value' => [['userId' => 1, 'title' => "x'); DROP TABLE posts; --"]],
            'unicode' => [['userId' => 3, 'title' => 'Привіт, світе']],
            'empty title' => [['userId' => 3, 'title' => '']],
        ];
    }

    #[DataProvider('newPosts')]
    public function testCreateReturnsTheStoredModel(array $attributes): void
    {
        $post = new Post();
        $post->userId = $attributes['userId'];
        $post->title = $attributes['title'];
        $post->author = null;

        $created = $this->posts->create($post);

        $this->assertSame(5, $created->id);
        $this->assertSame($attributes['title'], $created->title);
        $this->assertSame($attributes['userId'], $created->userId);
        $this->assertSame(5, count($this->posts->getAllModels()->all()));
    }

    public function testCreateIgnoresPropertiesThatAreNotFillable(): void
    {
        $post = new Post();
        $post->id = 99;
        $post->userId = 1;
        $post->title = 'new';
        $post->author = null;

        $this->assertSame(5, $this->posts->create($post)->id);
        $this->expectException(ModelNotFoundException::class);
        $this->posts->getModel(99);
    }

    public function testWithReturnsACopyAndKeepsTheRepository(): void
    {
        $withPosts = $this->users->with('posts');

        $this->assertNotSame($this->users, $withPosts);
        $this->assertFalse(isset($this->users->getModel(1)->posts));
        $this->assertTrue(isset($withPosts->getModel(1)->posts));
    }

    public function testWithAddsToTheRelationsAlreadyAsked(): void
    {
        $user = $this->users->with('posts')->with('profile')->getModel(1);

        $this->assertTrue(isset($user->posts));
        $this->assertTrue(isset($user->profile));
    }

    public function testAListOfIdsLongerThanOneQueryTakesIsLoadedInParts(): void
    {
        $ids = [...range(1, 40000), 1];

        $users = $this->users->with('posts')->getModelsByIDs($ids);

        $this->assertSame(count($this->users->getAllModels()->all()), count($users->all()));
        $this->assertTrue(isset($users->first()->posts));
    }

    public function testAFloatIsStoredWithAllItsDigits(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE numbers (amount REAL)');
        $connection = new Connection($pdo);
        $amount = 0.1 + 0.2;

        $connection->run($connection->query('numbers')->insert(['amount' => $amount]));

        $this->assertSame($amount, $pdo->query('SELECT amount FROM numbers')->fetchColumn());
    }

    public function testEmptySelectionLoadsNoRelations(): void
    {
        $this->assertTrue($this->users->with('posts.author')->getModelsByIDs([99])->isEmpty());
    }

    public function testColumnWithoutPropertyBecomesDynamicOne(): void
    {
        $user = $this->users->getAllModels(['id', 'name AS title'])->first();

        $this->assertSame('Anna', $user->title);
        $this->assertSame('Anna', $user->jsonSerialize()['title']);
    }

    public function testModelWithMagicSetterStaysStrict(): void
    {
        $strict = new class extends User {
            public function __set(string $name, mixed $value): void
            {
                throw new LogicException($name);
            }
        };
        $statement = $this->pdo->query('SELECT 1 AS title');

        $this->expectException(LogicException::class);

        $statement->fetchAll(PDO::FETCH_CLASS, $strict::class);
    }

    private static function newUser(string $name): User
    {
        $user = new User();
        $user->name = $name;
        $user->password = 'secret';

        return $user;
    }

    public function testCreatesManyModelsInOneBatch(): void
    {
        $created = $this->users->createBatch([self::newUser('Dan'), self::newUser('Eve'), self::newUser('Fay')], 2);

        $this->assertSame(3, $created);
        $this->assertSame(
            ['Anna', 'Boris', 'Clara', 'Dan', 'Eve', 'Fay'],
            $this->users->getAllModels()->pluck('name'),
        );
    }

    public function testUpdatesManyModelsByTheirIds(): void
    {
        $users = $this->users->getModelsByIDs([1, 3]);
        $users->all()[0]->name = 'Anna Maria';
        $users->all()[1]->name = 'Clara Bow';

        $changed = $this->users->updateBatch($users->all());

        $this->assertSame(2, $changed);
        $this->assertSame(['Anna Maria', 'Boris', 'Clara Bow'], $this->users->getAllModels()->pluck('name'));
    }

    public function testUpdatesManyModelsByAnotherKey(): void
    {
        $user = $this->users->getModel(2);
        $user->password = 'new';

        $this->assertSame(1, $this->users->updateBatch([$user], 'name'));
        $this->assertSame('new', $this->users->getModel(2)->password);
    }
}
