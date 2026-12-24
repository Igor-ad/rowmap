<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class AliasTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        return [
            'the table' => [
                fn() => self::aliased()->select(['id'])->from()->where('age', '>', 18)->orderBy('name'),
                'SELECT `u`.`id` FROM `users` AS `u` WHERE `u`.`age` > :param1 ORDER BY `u`.`name` ASC',
                [18],
            ],
            'conditions before from' => [
                fn() => self::aliased()->where('id', '=', 1)->from()->select(),
                'SELECT * FROM `users` AS `u` WHERE `u`.`id` = :param1',
                [1],
            ],
            'a group' => [
                fn() => self::aliased()->select()->from()->whereGroup(fn($group) => $group->where('id', '=', 1)),
                'SELECT * FROM `users` AS `u` WHERE (`u`.`id` = :param1)',
                [1],
            ],
            'the table joined to itself' => [
                fn() => self::aliased()
                    ->select(['name', 'manager.name AS managerName'])
                    ->from()
                    ->leftJoin('users as manager', 'id', '=', 'parentId'),
                'SELECT `u`.`name`, `manager`.`name` AS `managerName` FROM `users` AS `u`'
                . ' LEFT JOIN `users` AS `manager` ON `manager`.`id` = `u`.`parentId`',
            ],
            'a joined table' => [
                fn() => self::users()->join('posts AS p', 'userId', '=', 'id')->groupBy('title', 'p'),
                'SELECT * FROM `users` JOIN `posts` AS `p` ON `p`.`userId` = `users`.`id` GROUP BY `p`.`title`',
            ],
            'columns of two aliases' => [
                fn() => self::aliased()
                    ->select()
                    ->from()
                    ->crossJoin('users as other')
                    ->whereColumn('age', '>', 'other.age')
                    ->andWhereColumn('other.id', '!=', 'id')
                    ->orWhereColumn('parentId', '=', 'other.id'),
                'SELECT * FROM `users` AS `u` CROSS JOIN `users` AS `other` WHERE `u`.`age` > `other`.`age`'
                . ' AND `other`.`id` <> `u`.`id` OR `u`.`parentId` = `other`.`id`',
            ],
            'columns in a group' => [
                fn() => self::users()->whereGroup(fn($group) => $group->whereColumn('id', '=', 'parentId')),
                'SELECT * FROM `users` WHERE (`users`.`id` = `users`.`parentId`)',
            ],
            'cross join' => [
                fn() => self::aliased()->select()->from()->crossJoin('users as other'),
                'SELECT * FROM `users` AS `u` CROSS JOIN `users` AS `other`',
            ],
        ];
    }

    public static function wrongCalls(): array
    {
        return [
            'insert' => [fn() => self::aliased()->insert(['id' => 1])],
            'insert batch' => [fn() => self::aliased()->insertBatch([['id' => 1]])],
            'update' => [fn() => self::aliased()->update(['id' => 1])],
            'update batch' => [fn() => self::aliased()->updateBatch([['id' => 1, 'age' => 2]])],
            'delete' => [fn() => self::aliased()->delete()],
            'self join' => [fn() => self::aliased()->selfJoin('child', 'parent')],
            'alias without as' => [fn() => self::$builderClass::make('users u')],
            'two aliases' => [fn() => self::$builderClass::make('users as u as x')],
            'wrong other column' => [fn() => self::users()->whereColumn('id', '=', 'age; DROP')],
            'wrong column operator' => [fn() => self::users()->whereColumn('id', '=>', 'age')],
            'wrong join alias' => [fn() => self::users()->join('posts as p`', 'userId', '=', 'id')],
        ];
    }

    #[DataProvider('wrongCalls')]
    public function testWrongAliasThrows(Closure $call): void
    {
        $this->expectException(InvalidQueryException::class);

        $call();
    }

    private static function aliased(): QueryBuilderInterface
    {
        return self::$builderClass::make('users as u');
    }
}
