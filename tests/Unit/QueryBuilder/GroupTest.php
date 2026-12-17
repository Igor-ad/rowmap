<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Closure;

final class GroupTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $select = 'SELECT * FROM `users`';

        return [
            'group' => [fn() => self::users()->groupBy('age'), "$select GROUP BY `users`.`age`"],
            'group by other table' => [
                fn() => self::users()->join('posts', 'userId', '=', 'id')->groupBy('title', 'posts'),
                "$select JOIN `posts` ON `posts`.`userId` = `users`.`id` GROUP BY `posts`.`title`",
            ],
            'having count' => [fn() => self::users()->groupBy('age')->havingCount('id', '>', 1),
                "$select GROUP BY `users`.`age` HAVING COUNT(`users`.`id`) > :param1", [1]],
            'having sum' => [fn() => self::users()->groupBy('age')->havingSum('id', '>=', 1),
                "$select GROUP BY `users`.`age` HAVING SUM(`users`.`id`) >= :param1", [1]],
            'having avg' => [fn() => self::users()->groupBy('age')->havingAvg('id', '<', 1),
                "$select GROUP BY `users`.`age` HAVING AVG(`users`.`id`) < :param1", [1]],
            'having min' => [fn() => self::users()->groupBy('age')->havingMin('id', '<=', 1),
                "$select GROUP BY `users`.`age` HAVING MIN(`users`.`id`) <= :param1", [1]],
            'having max' => [fn() => self::users()->groupBy('age')->havingMax('id', '!=', 1),
                "$select GROUP BY `users`.`age` HAVING MAX(`users`.`id`) <> :param1", [1]],
            'order' => [fn() => self::users()->orderBy('name'), "$select ORDER BY `users`.`name` ASC"],
            'order, limit, offset' => [fn() => self::users()->orderBy('name', 'desc')->limit(5, 10),
                "$select ORDER BY `users`.`name` DESC LIMIT 5 OFFSET 10"],
            'use index' => [fn() => self::users()->useIndex(), "$select USE INDEX (`primary`)", [], true],
            'force index' => [fn() => self::users()->forceIndex('age'), "$select FORCE INDEX (`age`)", [], true],
            'ignore index' => [fn() => self::users()->ignoreIndex('age'), "$select IGNORE INDEX (`age`)", [], true],
        ];
    }
}
