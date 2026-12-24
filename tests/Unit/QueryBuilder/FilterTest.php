<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Closure;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

final class FilterTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $select = 'SELECT * FROM `users`';

        return [
            'where' => [fn() => self::users()->where('id', '>', 1), "$select WHERE `users`.`id` > :param1", [1]],
            'and, or' => [fn() => self::users()->where('id', '>=', 1)->andWhere('id', '<=', 9)->orWhere('id', '<', 0),
                "$select WHERE `users`.`id` >= :param1 AND `users`.`id` <= :param2"
                    . ' OR `users`.`id` < :param3', [1, 9, 0]],
            'not' => [fn() => self::users()->whereNot('id', '=', 1)->andNotWhere('age', '!=', 2),
                "$select WHERE NOT `users`.`id` = :param1 AND NOT `users`.`age` <> :param2", [1, 2]],
            'null, not null' => [fn() => self::users()->whereIsNull('name')->andIsNotNullWhere('age'),
                "$select WHERE `users`.`name` IS NULL AND `users`.`age` IS NOT NULL"],
            'not null, null' => [fn() => self::users()->whereIsNotNull('name')->andIsNullWhere('age'),
                "$select WHERE `users`.`name` IS NOT NULL AND `users`.`age` IS NULL"],
            'between' => [
                fn() => self::users()->whereBetween('id', 1, 2)->andBetween('age', 3, 4)->orBetween('id', 5, 6),
                "$select WHERE `users`.`id` BETWEEN :param1 AND :param2"
                    . ' AND `users`.`age` BETWEEN :param3 AND :param4'
                    . ' OR `users`.`id` BETWEEN :param5 AND :param6',
                [1, 2, 3, 4, 5, 6],
            ],
            'not between' => [fn() => self::users()->whereNotBetween('id', 1, 2)->andNotBetween('age', 3, 4),
                "$select WHERE `users`.`id` NOT BETWEEN :param1 AND :param2"
                    . ' AND `users`.`age` NOT BETWEEN :param3 AND :param4', [1, 2, 3, 4]],
            'in' => [fn() => self::users()->whereIn('id', [1, 2])->andNotInWhere('age', [3]),
                "$select WHERE `users`.`id` IN (:param1, :param2) AND `users`.`age` NOT IN (:param3)", [1, 2, 3]],
            'not in' => [fn() => self::users()->whereNotIn('id', [1])->andInWhere('age', [2]),
                "$select WHERE `users`.`id` NOT IN (:param1) AND `users`.`age` IN (:param2)", [1, 2]],
            'like' => [
                fn() => self::users()
                    ->whereLike('name', "a' OR 1=1")
                    ->andNotLikeWhere('name', 'b%')
                    ->orLikeWhere('name', 'c%'),
                "$select WHERE `users`.`name` LIKE :param1"
                    . ' AND `users`.`name` NOT LIKE :param2'
                    . ' OR `users`.`name` LIKE :param3',
                ["a' OR 1=1", 'b%', 'c%'],
            ],
            'not like' => [fn() => self::users()->whereNotLike('name', 'a%')->andLikeWhere('name', 'b%'),
                "$select WHERE `users`.`name` NOT LIKE :param1 AND `users`.`name` LIKE :param2", ['a%', 'b%']],
            'exists' => [fn() => self::users()->whereExists('SELECT 1 FROM posts'),
                "$select WHERE EXISTS (SELECT 1 FROM posts)"],
            'not exists' => [fn() => self::users()->whereNotExists('SELECT 1 FROM posts'),
                "$select WHERE NOT EXISTS (SELECT 1 FROM posts)"],
            'all' => [fn() => self::users()->whereAll('id', '>', 'SELECT userId FROM posts'),
                "$select WHERE `users`.`id` > ALL (SELECT userId FROM posts)", [], true],
            'any' => [fn() => self::users()->whereAny('id', '=', 'SELECT userId FROM posts'),
                "$select WHERE `users`.`id` = ANY (SELECT userId FROM posts)", [], true],
            'multi equal' => [fn() => self::users()->whereMultiFilterEqual(['id' => 1, 'age' => 0, 'name' => '']),
                "$select WHERE `users`.`id` = :param1 AND `users`.`age` = :param2"
                    . ' AND `users`.`name` = :param3', [1, 0, '']],
            'multi equal continued' => [
                fn() => self::users()->where('id', '>', 1)->andMultiFilterEqualWhere(['age' => 2]),
                "$select WHERE `users`.`id` > :param1 AND `users`.`age` = :param2",
                [1, 2],
            ],
            'multi' => [fn() => self::users()->whereMultiFilter([['field' => 'id', 'operator' => '>', 'value' => 1]])
                ->andMultiFilterWhere([['field' => 'age', 'operator' => '<', 'value' => 9]]),
                "$select WHERE `users`.`id` > :param1 AND `users`.`age` < :param2", [1, 9]],
            'empty multi' => [fn() => self::users()->whereMultiFilterEqual([])->whereMultiFilter([]), $select],
        ];
    }

    public static function invalidCalls(): array
    {
        return [
            'empty whereIn' => [fn() => self::users()->whereIn('id', [])],
            'empty whereNotIn' => [fn() => self::users()->whereNotIn('id', [])],
            'empty andInWhere' => [fn() => self::users()->whereIsNull('name')->andInWhere('id', [])],
            'empty andNotInWhere' => [fn() => self::users()->whereIsNull('name')->andNotInWhere('id', [])],
            'empty insert' => [fn() => self::table()->insert([])],
            'empty update' => [fn() => self::table()->update([])],
            'operator' => [fn() => self::users()->where('id', '=>', 1)],
            'field' => [fn() => self::users()->where('id` = 1 --', '=', 1)],
            'direction' => [fn() => self::users()->orderBy('id', 'ASC; DROP')],
            'table' => [fn() => self::$builderClass::make('us ers')],
            'insert key' => [fn() => self::table()->insert(['a`b' => 1])],
            'alias' => [fn() => self::table()->select(["id AS a'b"])],
        ];
    }

    #[DataProvider('invalidCalls')]
    public function testRejectsInvalidInput(Closure $call): void
    {
        $this->expectException(InvalidQueryException::class);

        $call();
    }

    public function testParamTypesMatchValues(): void
    {
        $builder = self::users()->whereIn('id', [1, false, 'a', null]);

        $expected = [PDO::PARAM_INT, PDO::PARAM_BOOL, PDO::PARAM_STR, PDO::PARAM_NULL];

        $this->assertSame($expected, array_column($builder->getParams(), 'type'));
    }

    public function testReadingSqlDoesNotChangeTheBuilder(): void
    {
        $builder = self::users();

        $this->assertSame($builder->getSql(), $builder->getSql());
    }
}
