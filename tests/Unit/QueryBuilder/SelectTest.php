<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

final class SelectTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $select = 'SELECT * FROM `users`';

        return [
            'all' => [fn() => self::users(), $select],
            'fields and alias' => [fn() => self::table()->select(['id', 'name AS title'])->from(),
                "SELECT `users`.`id`, `users`.`name` AS `title` FROM `users`"],
            'raw fields' => [fn() => self::table()->select('id, age + 1 AS next')->from(),
                'SELECT id, age + 1 AS next FROM `users`'],
            'distinct' => [fn() => self::table()->selectDistinct(['name', 'age AS years'])->from(),
                'SELECT DISTINCT `users`.`name`, `users`.`age` AS `years` FROM `users`'],
            'distinct all' => [fn() => self::table()->selectDistinct()->from(), 'SELECT DISTINCT * FROM `users`'],
            'join field' => [
                fn() => self::table()
                    ->select(['id'])
                    ->selectJoin('posts', 'title AS post')
                    ->from()
                    ->join('posts', 'userId', '=', 'id'),
                'SELECT `users`.`id`, `posts`.`title` AS `post` FROM `users`'
                    . ' JOIN `posts` ON `posts`.`userId` = `users`.`id`',
            ],
            'concat' => [fn() => self::table()->select(['id'])->concat("name, ' ', age", 'label')->from(),
                "SELECT `users`.`id`, CONCAT(name, ' ', age) AS `label` FROM `users`", [], true],
            'raw start' => [fn() => self::table('SELECT u.* FROM users u')->limit(1),
                'SELECT u.* FROM users u LIMIT 1'],
        ];
    }
}
