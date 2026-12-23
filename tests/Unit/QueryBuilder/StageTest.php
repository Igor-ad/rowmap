<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\Stage;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The query is assembled by the stages, the order of the calls does not matter */
final class StageTest extends TestCase
{
    private static function users(): QueryBuilderInterface
    {
        return MySqlQueryBuilder::make('users');
    }

    public static function callsInAnyOrder(): array
    {
        $sql = 'SELECT * FROM `users` JOIN `posts` ON `posts`.`userId` = `users`.`id` WHERE `users`.`age` > :param1'
            . ' GROUP BY `users`.`age` HAVING COUNT(`users`.`id`) > :param2 ORDER BY `users`.`name` ASC LIMIT 5';

        return [
            'in the order of SQL' => [fn() => self::users()
                ->select()->from()->join('posts', 'userId', '=', 'id')->where('age', '>', 18)
                ->groupBy('age')->havingCount('id', '>', 1)->orderBy('name')->limit(5), $sql],
            'reversed' => [fn() => self::users()
                ->limit(5)->orderBy('name')->havingCount('id', '>', 1)->groupBy('age')->where('age', '>', 18)
                ->join('posts', 'userId', '=', 'id')->from()->select(), $sql],
            'mixed' => [fn() => self::users()
                ->where('age', '>', 18)->from()->orderBy('name')->select()->limit(5)->groupBy('age')
                ->join('posts', 'userId', '=', 'id')->havingCount('id', '>', 1), $sql],
        ];
    }

    /** The numbers of the placeholders follow the calls, the values are bound by name, so they are not compared */
    #[DataProvider('callsInAnyOrder')]
    public function testCallsInAnyOrderGiveTheSameQuery(Closure $build, string $sql): void
    {
        $withoutNumbers = fn(string $text): string => (string) preg_replace('/:param\d+/', '?', $text);

        $this->assertSame($withoutNumbers($sql) . ';', $withoutNumbers($build()->getSql()));
    }

    public function testConditionsKeepTheOrderOfTheCalls(): void
    {
        $builder = self::users()->limit(1)->where('id', '>', 0)->select()->andWhere('name', '=', 'a')
            ->from()->orWhere('age', '<', 5);

        $this->assertSame(
            'SELECT * FROM `users` WHERE `users`.`id` > :param1 AND `users`.`name` = :param2'
            . ' OR `users`.`age` < :param3 LIMIT 1;',
            $builder->getSql(),
        );
    }

    public function testWhereStandsFirstWhateverTheOrderOfAndOr(): void
    {
        $builder = self::users()->select()->from()
            ->orWhere('age', '<', 5)
            ->andBetween('id', 1, 9)
            ->andNotWhere('name', '=', 'a')
            ->where('id', '>', 0);

        $this->assertSame(
            'SELECT * FROM `users` WHERE `users`.`id` > :param5 OR `users`.`age` < :param1'
            . ' AND `users`.`id` BETWEEN :param2 AND :param3 AND NOT `users`.`name` = :param4;',
            $builder->getSql(),
        );
    }

    public static function secondWhere(): array
    {
        return [
            'where and where' => [fn() => self::users()->select()->from()->where('id', '>', 1)->where('id', '<', 9)],
            'where and whereIn' => [fn() => self::users()->select()->from()->where('id', '>', 1)->whereIn('id', [1])],
            'whereLike and whereIsNull' => [
                fn() => self::users()->select()->from()->whereLike('name', 'a%')->whereIsNull('age'),
            ],
        ];
    }

    #[DataProvider('secondWhere')]
    public function testSecondWhereThrowsWhenTheQueryIsAssembled(Closure $build): void
    {
        $builder = $build();

        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage('WHERE');

        $builder->getSql();
    }

    public function testColumnsStayAfterSelectWhateverTheOrder(): void
    {
        $builder = self::users()->selectJoin('posts', 'title')->from()->select(['id']);

        $this->assertSame('SELECT `users`.`id`, `posts`.`title` FROM `users`;', $builder->getSql());
    }

    public function testRepeatedOrderByAndGroupByMakeLists(): void
    {
        $builder = self::users()->select()->from()
            ->orderBy('name')->orderBy('age', 'desc')->groupBy('age')->groupBy('name');

        $this->assertSame(
            'SELECT * FROM `users` GROUP BY `users`.`age`, `users`.`name`'
            . ' ORDER BY `users`.`name` ASC, `users`.`age` DESC;',
            $builder->getSql(),
        );
    }

    public function testIndexHintStaysRightAfterTheTable(): void
    {
        $builder = MySqlQueryBuilder::make('users')->where('age', '>', 1)->useIndex('idx')->from()->select();

        $this->assertSame(
            'SELECT * FROM `users` USE INDEX (`idx`) WHERE `users`.`age` > :param1;',
            $builder->getSql(),
        );
        $this->assertSame(
            'SELECT * FROM `users` INDEXED BY `idx`;',
            SqliteQueryBuilder::make('users')->indexedBy('idx')->from()->select()->getSql(),
        );
    }

    public function testPostgresqlAssemblesByStagesToo(): void
    {
        $builder = PostgreSqlQueryBuilder::make('users')->limit(2)->whereILike('name', 'a%')->from()->select();

        $this->assertSame(
            'SELECT * FROM "users" WHERE "users"."name" ILIKE :param1 LIMIT 2;',
            $builder->getSql(),
        );
    }

    public static function partsAddedTwice(): array
    {
        return [
            'two SELECT' => [fn() => self::users()->select()->selectCount(), 'SELECT, INSERT, UPDATE or DELETE'],
            'SELECT and DELETE' => [fn() => self::users()->select()->delete(), 'SELECT, INSERT, UPDATE or DELETE'],
            'INSERT and UPDATE' => [
                fn() => self::users()->insert(['name' => 'a'])->update(['name' => 'b']),
                'SELECT, INSERT, UPDATE or DELETE',
            ],
            'two FROM' => [fn() => self::users()->select()->from()->from(), 'FROM'],
            'two LIMIT' => [fn() => self::users()->select()->from()->limit(1)->limit(2), 'LIMIT'],
        ];
    }

    #[DataProvider('partsAddedTwice')]
    public function testPartsThatStandOnceThrowWhenTheQueryIsAssembled(Closure $build, string $part): void
    {
        $builder = $build();

        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage($part);

        $builder->getSql();
    }

    public function testRawSqlStartIsNotCheckedForRepeats(): void
    {
        $builder = MySqlQueryBuilder::make('users', 'SELECT u.* FROM users u')->select()->limit(1);

        $this->assertSame('SELECT u.* FROM users uSELECT * LIMIT 1;', $builder->getSql());
    }

    public function testStagesAreInTheOrderOfSql(): void
    {
        $weights = array_map(fn(Stage $stage): int => $stage->value, Stage::cases());

        $sorted = $weights;
        sort($sorted);

        $this->assertSame($sorted, $weights);
        $this->assertSame([Stage::Operation, Stage::From, Stage::Where, Stage::Limit, Stage::Conflict],array_values(array_filter(
            Stage::cases(),
            fn(Stage $stage): bool => $stage->onceName() !== null,
        )));
    }
}
