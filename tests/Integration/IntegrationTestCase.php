<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use Autodoctor\Rowmap\Examples\Database\ExampleSeeder;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Examples\Repositories\UserRepository;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** The same queries are executed on a real database and their results are compared */
abstract class IntegrationTestCase extends TestCase
{
    protected Connection $connection;
    protected PDO $pdo;

    abstract protected function createPdo(): PDO;

    /** Column definition of an auto increment primary key */
    abstract protected function primaryKey(): string;

    /** Quote character of names, needed in hand written SQL */
    protected function quote(): string
    {
        return '`';
    }

    protected function setUp(): void
    {
        $pdo = $this->pdo = $this->createPdo();
        $this->connection = new Connection($pdo);
        foreach (IntegrationSchema::statements($this->primaryKey(), $this->quote()) as $statement) {
            $pdo->exec($statement);
        }

        foreach (['users' => IntegrationData::USERS, 'posts' => IntegrationData::POSTS] as $table => $rows) {
            foreach ($rows as $row) {
                $this->connection->run($this->table($table)->insert($row));
            }
        }
    }

    public function testTransactionKeepsAllTheChangesOrNone(): void
    {
        $count = fn(): int => (int) $this->connection->fetchValue($this->table()->selectCount()->from());
        $before = $count();

        try {
            $this->connection->transaction(function (): void {
                $this->connection->run($this->table()->delete()->where('id', '>', 0));

                throw new RuntimeException('stop');
            });
            $this->fail('The exception must arrive');
        } catch (RuntimeException) {
            $this->assertSame($before, $count());
        }

        $this->connection->transaction(
            fn() => $this->connection->run($this->table()->delete()->where('id', '>', 0)),
        );
        $this->assertSame(0, $count());
    }

    public function testRolledBackSavepointKeepsTheOuterChanges(): void
    {
        $count = fn(): int => (int) $this->connection->fetchValue($this->table()->selectCount()->from());
        $outer = $this->connection->beginTransaction();
        $this->connection->run($this->table()->delete()->where('id', '=', 1));
        $left = $count();
        $inner = $this->connection->beginTransaction();
        $this->connection->run($this->table()->delete()->where('id', '>', 0));
        $inner->rollBack();

        $this->assertSame($left, $count());
        $outer->rollBack();
        $this->assertSame($left + 1, $count());
    }

    protected function table(string $table = 'users'): QueryBuilderInterface
    {
        return $this->connection->query($table);
    }

    protected function users(): QueryBuilderInterface
    {
        return $this->table()->select()->from();
    }

    /** @return string[] sorted names of the found users */
    protected function names(QueryBuilderInterface $builder): array
    {
        $names = array_column($this->connection->fetchAssoc($builder), 'name');
        sort($names);

        return $names;
    }

    /** @return int[] the first column of every row */
    private function numbers(QueryBuilderInterface $builder): array
    {
        return array_map('intval', $this->connection->run($builder)->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testComparisonConditions(): void
    {
        $this->assertSame(['Anna'], $this->names($this->users()->where('age', '>', 20)));
        $this->assertSame(['Clara'], $this->names($this->users()->where('age', '=', 20)->andWhere('id', '>', 2)));
        $this->assertSame(['Anna', 'Boris'], $this->names($this->users()->where('id', '=', 1)->orWhere('id', '=', 2)));
        $this->assertSame(['Boris', 'Clara'], $this->names($this->users()->whereNot('id', '=', 1)));
    }

    public function testNullBetweenInAndLikeConditions(): void
    {
        $this->assertSame(['Anna', 'Clara'], $this->names($this->users()->whereIsNull('parentId')));
        $this->assertSame(['Boris'], $this->names($this->users()->whereIsNotNull('parentId')));
        $this->assertSame(['Boris', 'Clara'], $this->names($this->users()->whereBetween('age', 10, 25)));
        $this->assertSame(['Anna'], $this->names($this->users()->whereNotBetween('age', 10, 25)));
        $this->assertSame(['Anna', 'Clara'], $this->names($this->users()->whereIn('id', [1, 3])));
        $this->assertSame(['Boris'], $this->names($this->users()->whereNotIn('id', [1, 3])));
        $this->assertSame(['Boris'], $this->names($this->users()->whereLike('name', 'Bo%')));
        $this->assertSame(['Anna', 'Clara'], $this->names($this->users()->whereNotLike('name', 'Bo%')));
        $this->assertSame([], $this->names($this->users()->whereLike('name', "a' OR '1'='1")));
    }

    public function testSubQueries(): void
    {
        $this->assertCount(3, $this->names($this->users()->whereExists('SELECT 1 FROM posts')));
        $this->assertSame([], $this->names($this->users()->whereNotExists('SELECT 1 FROM posts')));
    }

    public function testAggregates(): void
    {
        $this->assertSame([3], $this->numbers($this->table()->selectCount()->from()));
        $this->assertSame([70], $this->numbers($this->table()->selectSum('age')->from()));
        $this->assertSame([20], $this->numbers($this->table()->selectMin('age')->from()));
        $this->assertSame([30], $this->numbers($this->table()->selectMax('age')->from()));
        $this->assertSame([23], $this->numbers($this->table()->selectAvg('age')->from()));
    }

    public function testAggregatesInOneQuery(): void
    {
        $builder = $this->table()->selectMin('age', 'youngest')->selectMax('age', 'oldest')->from();

        $this->assertEquals([['youngest' => 20, 'oldest' => 30]], $this->connection->fetchAssoc($builder));
    }

    public function testUnion(): void
    {
        $builder = $this->table()->select(['name'])->from()
            ->where('id', '=', 1)
            ->unionAll('users', fn($users) => $users->select(['name'])->where('id', '>', 1))
            ->orderBy('name', 'desc')
            ->limit(2);

        $this->assertSame(['Clara', 'Boris'], array_column($this->connection->fetchAssoc($builder), 'name'));
    }

    public function testGroupingAndHaving(): void
    {
        $builder = $this->table()->select(['age'])->from()->groupBy('age')->havingCount('id', '>', 1);

        $this->assertSame([20], $this->numbers($builder));
    }

    public function testJoins(): void
    {
        $inner = $this->users()->join('posts', 'userId', '=', 'id');
        $left = $this->users()->leftJoin('posts', 'userId', '=', 'id');

        $this->assertCount(2, $this->connection->fetchAssoc($inner));
        $this->assertCount(4, $this->connection->fetchAssoc($left));
        $this->assertCount(6, $this->connection->fetchAssoc($this->users()->crossJoin('posts')));
    }

    public function testOrderLimitAndOffset(): void
    {
        $rows = $this->connection->fetchAssoc($this->users()->orderBy('name', 'desc')->limit(2, 1));

        $this->assertSame(['Boris', 'Anna'], array_column($rows, 'name'));
    }

    public function testUpdateAndDelete(): void
    {
        $this->connection->run($this->table()->update(['name' => 'Bella'])->where('id', '=', 2));
        $this->connection->run($this->table()->delete()->where('id', '=', 3));

        $this->assertSame(['Anna', 'Bella'], $this->names($this->users()));
    }

    public function testRepositoryCreatesPaginatesAndLoadsRelations(): void
    {
        $users = new UserRepository($this->connection);
        $model = new User();
        $model->name = 'Dan';
        $model->password = 'x';

        $this->assertSame(4, (int) $users->create($model)->id);
        $this->assertCount(2, $users->getPage(2, 2)->items);
        $this->assertCount(2, $users->with('posts')->getModel(1)->posts);
    }

    public function testRepositoryGetsPagesWithTheirMeta(): void
    {
        $users = new UserRepository($this->connection);

        $middle = $users->getPage(1, afterId: 1);
        $earlier = $users->getPage(2, beforeId: 3);

        $this->assertSame([2], $middle->items->pluck('id'));
        $this->assertTrue($middle->meta->hasPrevious);
        $this->assertTrue($middle->meta->hasNext);
        $this->assertSame([1, 2], $earlier->items->pluck('id'));
        $this->assertFalse($earlier->meta->hasPrevious);
        $this->assertTrue($earlier->meta->hasNext);
    }

    public function testReturnsModelsWithNestedRelations(): void
    {
        $users = (new UserRepository($this->connection))->with('posts.author')->getPage(10)->items;

        $anna = ['id' => 1, 'name' => 'Anna', 'age' => 30, 'parentId' => null];
        $expected = [
            $anna + ['posts' => [
                ['id' => 1, 'userId' => 1, 'title' => 'first', 'author' => $anna],
                ['id' => 2, 'userId' => 1, 'title' => 'second', 'author' => $anna],
            ]],
            ['id' => 2, 'name' => 'Boris', 'age' => 20, 'parentId' => 1, 'posts' => []],
            ['id' => 3, 'name' => 'Clara', 'age' => 20, 'parentId' => null, 'posts' => []],
        ];

        $this->assertInstanceOf(User::class, $users->first()->posts->first()->author);
        // passwords are hidden on every level
        $this->assertEquals($expected, json_decode(json_encode($users), true));
    }

    public function testExampleTablesAreCreatedAndLoadedWithEveryKindOfRelation(): void
    {
        foreach (['users', 'posts', 'profiles', 'roles', 'user_roles'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS $table");
        }

        ExampleSchema::create($this->pdo);
        ExampleSeeder::seed($this->connection);

        $users = (new UserRepository($this->connection))
            ->with('posts.author', 'profile', 'userRoles.role')
            ->getPage(10)->items;

        $this->assertSame(['Anna', 'Boris', 'Clara'], $users->pluck('name'));
        [$anna, $boris, $clara] = $users->all();

        $this->assertSame(['first', 'second'], $anna->posts->pluck('title'));
        $this->assertSame('Anna', $anna->posts->first()->author->name);
        $this->assertSame([], $clara->posts->all());

        $this->assertSame('Likes PHP', $anna->profile->bio);
        $this->assertNull($clara->profile);

        $titles = fn($user) => array_map(fn($link) => $link->role->title, $user->userRoles->all());
        $this->assertSame([['admin', 'editor'], ['editor'], []], array_map($titles, [$anna, $boris, $clara]));
    }

    public function testUpsertInsertsNewRowsAndUpdatesTheExistingOnes(): void
    {
        $first = $this->connection->fetchAssoc($this->users()->orderBy('id')->limit(1))[0];
        $rows = [
            ['id' => $first['id'], 'name' => 'Changed', 'age' => 70],
            ['id' => 100, 'name' => 'Added', 'age' => 20],
        ];

        $this->connection->upsertBatch('users', $rows, ['id'], ['age'], 1);

        $existing = $this->users()->where('id', '=', $first['id']);
        $this->assertSame([70], array_map('intval', array_column($this->connection->fetchAssoc($existing), 'age')));
        $this->assertSame([$first['name']], $this->names($this->users()->where('id', '=', $first['id'])));
        $this->assertSame(['Added'], $this->names($this->users()->where('id', '=', 100)));
    }

    public function testInsertsManyRowsInChunksAndUpdatesManyRowsWithTheirOwnValues(): void
    {
        $rows = array_map(fn(int $number): array => ['name' => "New $number", 'age' => $number], range(1, 7));

        $this->assertSame(7, $this->connection->insertBatch('users', $rows, 3));
        $this->assertCount(10, $this->connection->fetchAssoc($this->users()));

        $ids = array_map('intval', array_column($this->connection->fetchAssoc($this->users()), 'id'));
        sort($ids);
        $changes = [
            ['id' => $ids[8], 'name' => 'Renamed 1', 'age' => null],
            ['id' => $ids[9], 'name' => 'Renamed 2', 'age' => 55],
        ];

        $this->assertSame(2, $this->connection->updateBatch('users', $changes, 'id', 1));

        $rows = $this->connection->fetchAssoc($this->users()->where('name', '=', 'Renamed 2'));
        $this->assertSame([55], array_map('intval', array_column($rows, 'age')));
        $nullAge = $this->users()->whereIsNull('age')->andWhere('name', '=', 'Renamed 1');
        $this->assertSame(['Renamed 1'], $this->names($nullAge));
        $untouched = $this->users()->where('id', '=', $ids[3]);
        $this->assertSame(['New 1'], $this->names($untouched));
    }
}
