<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class UnionTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $titles = fn(QueryBuilderInterface $posts) => $posts->select(['title', 'id']);
        $names = fn() => self::table()->select(['name', 'id'])->from();

        return [
            'union and union all' => [
                fn() => $names()->union('posts', $titles)->unionAll('users as u', fn($q) => $q->select(['name', 'id'])),
                'SELECT `users`.`name`, `users`.`id` FROM `users` UNION SELECT'
                . ' `posts`.`title`, `posts`.`id` FROM `posts`'
                . ' UNION ALL SELECT `u`.`name`, `u`.`id` FROM `users` AS `u`',
            ],
            'params go on through a union' => [
                fn() => self::table()->select(['name'])->from()
                    ->union('posts', fn($posts) => $posts->select(['title'])->where('id', '>', 2))
                    ->where('age', '>', 18),
                'SELECT `users`.`name` FROM `users` WHERE `users`.`age` > :param2'
                . ' UNION SELECT `posts`.`title` FROM `posts` WHERE `posts`.`id` > :param1',
                [2, 18],
            ],
            'order and limit of the whole result' => [
                fn() => $names()->orderBy('name', 'desc')
                    ->limit(3)
                    ->union('posts', $titles)
                    ->orderBy('id'),
                'SELECT `users`.`name`, `users`.`id` FROM `users` UNION SELECT'
                . ' `posts`.`title`, `posts`.`id` FROM `posts`'
                . ' ORDER BY `name` DESC, `id` ASC LIMIT 3',
            ],
            'union in a list' => [
                fn() => self::users()->whereIn('name', 'posts', fn($posts) => $posts
                    ->select(['title'])
                    ->union('users as u', fn($q) => $q->select(['name']))),
                'SELECT * FROM `users` WHERE `users`.`name` IN (SELECT `posts`.`title` FROM `posts`'
                . ' UNION SELECT `u`.`name` FROM `users` AS `u`)',
            ],
        ];
    }

    public static function wrongUnions(): array
    {
        $union = fn(Closure $select) => self::users()->union('posts', $select);

        return [
            'no select' => [fn() => $union(fn($posts) => $posts)],
            'order inside' => [fn() => $union(fn($posts) => $posts->select()->orderBy('id'))],
            'limit inside' => [fn() => $union(fn($posts) => $posts->select()->limit(1))],
            'union inside' => [fn() => $union(fn($posts) => $posts->select()->union('users', fn($q) => $q->select()))],
            'a table in the order' => [
                fn() => $union(fn($posts) => $posts->select())->orderBy('users.name')->getSql(),
            ],
            'union in a write' => [fn() => self::table()->delete()->union('posts', fn($q) => $q->select())->getSql()],
            'union in a group' => [
                fn() => self::users()->whereGroup(fn($group) => $group->union('posts', fn($q) => $q->select())),
            ],
        ];
    }

    #[DataProvider('wrongUnions')]
    public function testWrongUnionThrows(Closure $call): void
    {
        $this->expectException(InvalidQueryException::class);

        $call();
    }
}
