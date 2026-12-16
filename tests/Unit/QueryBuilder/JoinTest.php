<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Closure;

final class JoinTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $select = 'SELECT * FROM `users`';

        return [
            'join' => [fn() => self::users()->join('posts', 'userId', '=', 'id'),
                "$select JOIN `posts` ON `posts`.`userId` = `users`.`id`"],
            'left join' => [
                fn() => self::users()->leftJoin('posts', 'userId', '=', 'id')->where('posts.title', '=', 'x'),
                "$select LEFT JOIN `posts` ON `posts`.`userId` = `users`.`id` WHERE `posts`.`title` = :param1",
                ['x'],
            ],
            'right join' => [fn() => self::users()->rightJoin('posts', 'userId', '=', 'id'),
                "$select RIGHT JOIN `posts` ON `posts`.`userId` = `users`.`id`"],
            'cross join' => [fn() => self::users()->crossJoin('posts'), "$select CROSS JOIN `posts`"],
            'self join' => [fn() => self::users()->selfJoin('child', 'parent')->where('child.parentId', '>', 0),
                "$select `child`, `users` `parent` WHERE `child`.`parentId` > :param1", [0]],
        ];
    }
}
