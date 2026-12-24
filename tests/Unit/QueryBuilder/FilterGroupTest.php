<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Interfaces\FilterInterface;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class FilterGroupTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $admins = fn(FilterInterface $group) => $group
            ->where('name', '=', 'admin')
            ->orWhere('name', '=', 'editor');

        return [
            'a group after a condition' => [
                fn() => self::users()->where('age', '>', 18)->andWhereGroup($admins),
                'SELECT * FROM `users` WHERE `users`.`age` > :param1'
                . ' AND (`users`.`name` = :param2 OR `users`.`name` = :param3)',
                [18, 'admin', 'editor'],
            ],
            'a condition after a group' => [
                fn() => self::users()->whereGroup($admins)->andWhere('age', '>', 18),
                'SELECT * FROM `users` WHERE (`users`.`name` = :param1 OR `users`.`name` = :param2)'
                . ' AND `users`.`age` > :param3',
                ['admin', 'editor', 18],
            ],
            'or a group' => [
                fn() => self::users()->where('id', '=', 1)->orWhereGroup(
                    fn(FilterInterface $group) => $group->whereIsNull('parentId')->andLikeWhere('name', 'a%'),
                ),
                'SELECT * FROM `users` WHERE `users`.`id` = :param1'
                . ' OR (`users`.`parentId` IS NULL AND `users`.`name` LIKE :param2)',
                [1, 'a%'],
            ],
            'a group inside a group' => [
                fn() => self::users()->whereGroup(
                    fn(FilterInterface $group) => $group->where('id', '>', 0)->andWhereGroup($admins),
                ),
                'SELECT * FROM `users` WHERE (`users`.`id` > :param1'
                . ' AND (`users`.`name` = :param2 OR `users`.`name` = :param3))',
                [0, 'admin', 'editor'],
            ],
            'a group in an update' => [
                fn() => self::table()->update(['age' => 30])->whereGroup($admins),
                'UPDATE `users` SET `age` = :param1'
                . ' WHERE (`users`.`name` = :param2 OR `users`.`name` = :param3)',
                [30, 'admin', 'editor'],
            ],
        ];
    }

    public static function wrongGroups(): array
    {
        return [
            'empty' => [fn(FilterInterface $group) => null, 'A group needs at least one condition.'],
            'no first condition' => [
                fn(FilterInterface $group) => $group->orWhere('id', '=', 1),
                'A condition with AND or OR needs a WHERE condition before it.',
            ],
            'two first conditions' => [
                fn(FilterInterface $group) => $group->where('id', '=', 1)->where('id', '=', 2),
                'A query has only one WHERE, it was added more than once.',
            ],
            'not a condition' => [
                fn(FilterInterface $group) => $group->where('id', '=', 1)->limit(1),
                'A group takes only conditions, it cannot have LIMIT.',
            ],
        ];
    }

    #[DataProvider('wrongGroups')]
    public function testWrongGroupThrows(Closure $conditions, string $message): void
    {
        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage($message);

        self::users()->whereGroup($conditions);
    }
}
