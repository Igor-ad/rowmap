<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class WriteTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $select = 'SELECT * FROM `users`';

        return [
            'insert' => [fn() => self::table()->insert(['name' => 'n', 'age' => null]),
                'INSERT INTO `users` (`name`, `age`) VALUES (:param1, :param2)', ['n', null]],
            'insert a batch of rows' => [
                fn() => self::table()->insertBatch([['name' => 'a', 'age' => 1], ['name' => 'b', 'age' => 2]]),
                'INSERT INTO `users` (`name`, `age`) VALUES (:param1, :param2), (:param3, :param4)',
                ['a', 1, 'b', 2],
            ],
            'insert a batch of rows with the columns in another order' => [
                fn() => self::table()->insertBatch([['name' => 'a', 'age' => 1], ['age' => 2, 'name' => 'b']]),
                'INSERT INTO `users` (`name`, `age`) VALUES (:param1, :param2), (:param3, :param4)',
                ['a', 1, 'b', 2],
            ],
            'insert a batch of rows keeps NULL' => [fn() => self::table()->insertBatch([['name' => null]]),
                'INSERT INTO `users` (`name`) VALUES (:param1)', [null]],
            'update a batch of rows' => [
                fn() => self::table()->updateBatch([['id' => 1, 'name' => 'a'], ['id' => 2, 'name' => 'b']]),
                'UPDATE `users` SET `name` = CASE `id` WHEN :param1 THEN :param2 WHEN :param3 THEN :param4'
                . ' ELSE `name` END WHERE `id` IN (:param5, :param6)',
                [1, 'a', 2, 'b', 1, 2],
            ],
            'update a batch of rows by another key, several columns' => [
                fn() => self::table()->updateBatch([['name' => 'x', 'age' => 1, 'id' => 7]], 'name'),
                'UPDATE `users` SET `age` = CASE `name` WHEN :param1 THEN :param2 ELSE `age` END,'
                . ' `id` = CASE `name` WHEN :param3 THEN :param4 ELSE `id` END WHERE `name` IN (:param5)',
                ['x', 1, 'x', 7, 'x'],
            ],
            'update' => [fn() => self::table()->update(['name' => 'new'])->where('name', '=', 'old'),
                'UPDATE `users` SET `name` = :param1 WHERE `users`.`name` = :param2', ['new', 'old']],
            'delete' => [fn() => self::table()->delete()->where('id', '=', 1),
                'DELETE FROM `users` WHERE `users`.`id` = :param1', [1]],
        ];
    }

    public static function invalidBatches(): array
    {
        return [
            'no rows to insert' => [fn() => self::table()->insertBatch([])],
            'rows without columns' => [fn() => self::table()->insertBatch([[]])],
            'a row is not an array' => [fn() => self::table()->insertBatch([['name' => 'a'], 'b'])],
            'a row has another number of columns' => [
                fn() => self::table()->insertBatch([['a' => 1], ['a' => 1, 'b' => 2]]),
            ],
            'a row has another column' => [fn() => self::table()->insertBatch([['a' => 1], ['b' => 1]])],
            'a bad column name' => [fn() => self::table()->insertBatch([['a b' => 1]])],
            'no rows to update' => [fn() => self::table()->updateBatch([])],
            'update rows without the key' => [fn() => self::table()->updateBatch([['name' => 'a']])],
            'update rows with the key only' => [fn() => self::table()->updateBatch([['id' => 1]])],
            'update rows of different columns' => [
                fn() => self::table()->updateBatch([['id' => 1, 'name' => 'a'], ['id' => 2, 'age' => 5]]),
            ],
            'update rows that are not arrays' => [fn() => self::table()->updateBatch(['id'])],
        ];
    }

    #[DataProvider('invalidBatches')]
    public function testRejectsBrokenBatches(Closure $build): void
    {
        $this->expectException(InvalidQueryException::class);

        $build();
    }
}
