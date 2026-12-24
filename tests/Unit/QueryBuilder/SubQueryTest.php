<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

final class SubQueryTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        $ofUser = fn(QueryBuilderInterface $posts) => $posts->whereColumn('userId', '=', 'users.id');
        $sub = 'SELECT 1 FROM `posts` WHERE `posts`.`userId` = `users`.`id`';
        $titled = fn(string $title) => fn(QueryBuilderInterface $posts) => $posts->where('title', '=', $title);
        $byTitle = 'SELECT 1 FROM `posts` WHERE `posts`.`title` = ';

        return [
            'params go on around the subquery' => [
                fn() => self::users()->where('age', '>', 18)
                    ->andExistsWhere('posts', fn($posts) => $posts
                        ->whereColumn('userId', '=', 'users.id')
                        ->andWhere('title', '=', 'News'))
                    ->andWhere('id', '<', 9),
                'SELECT * FROM `users` WHERE `users`.`age` > :param1'
                . " AND EXISTS ($sub AND `posts`.`title` = :param2) AND `users`.`id` < :param3",
                [18, 'News', 9],
            ],
            'every exists method' => [
                fn() => self::users()->whereExists('posts', $ofUser)
                    ->andExistsWhere('posts', $titled('a'))
                    ->andNotExistsWhere('posts', $titled('b'))
                    ->orExistsWhere('posts', $titled('c'))
                    ->orNotExistsWhere('posts', $titled('d')),
                "SELECT * FROM `users` WHERE EXISTS ($sub) AND EXISTS ($byTitle:param1)"
                . " AND NOT EXISTS ($byTitle:param2) OR EXISTS ($byTitle:param3) OR NOT EXISTS ($byTitle:param4)",
                ['a', 'b', 'c', 'd'],
            ],
            'aliases, a join and a group' => [
                fn() => self::$builderClass::make('users as u')->select()->from()
                    ->whereNotExists('posts as p', fn($posts) => $posts
                        ->join('users as author', 'id', '=', 'userId')
                        ->whereColumn('p.userId', '=', 'u.id')
                        ->andWhereGroup(fn($group) => $group
                            ->where('author.age', '>', 1)
                            ->orWhere('title', '=', 'x'))),
                'SELECT * FROM `users` AS `u` WHERE NOT EXISTS (SELECT 1 FROM `posts` AS `p`'
                . ' JOIN `users` AS `author` ON `author`.`id` = `p`.`userId`'
                . ' WHERE `p`.`userId` = `u`.`id` AND (`author`.`age` > :param1 OR `p`.`title` = :param2))',
                [1, 'x'],
            ],
            'a subquery inside a subquery' => [
                fn() => self::users()->whereExists('posts', fn($posts) => $posts
                    ->where('id', '>', 0)
                    ->andExistsWhere('users as u', fn($authors) => $authors->where('id', '=', 2))),
                'SELECT * FROM `users` WHERE EXISTS (SELECT 1 FROM `posts` WHERE `posts`.`id` > :param1'
                . ' AND EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`id` = :param2))',
                [0, 2],
            ],
        ];
    }

    public static function wrongSubQueries(): array
    {
        return [
            'second select' => [fn() => self::users()->whereExists('posts', fn($posts) => $posts->select())],
            'write' => [fn() => self::users()->whereExists('posts', fn($posts) => $posts->delete())],
            'table' => [fn() => self::users()->whereExists('po sts', fn($posts) => $posts)],
        ];
    }

    #[DataProvider('wrongSubQueries')]
    public function testWrongSubQueryThrows(Closure $call): void
    {
        $this->expectException(InvalidQueryException::class);

        $call();
    }
}
