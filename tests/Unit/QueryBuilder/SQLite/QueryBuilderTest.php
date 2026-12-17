<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder\SQLite;

use Autodoctor\Rowmap\Database\Connection;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder;
use Autodoctor\Rowmap\Tests\Unit\QueryBuilder\QueryTestCase;
use PDO;

final class QueryBuilderTest extends QueryTestCase
{
    public static function queries(): array
    {
        return [
            'concat' => [
                fn() => QueryBuilder::make('users')
                    ->select(['id'])
                    ->concat(['`name`', "' '", '`age`'], 'label')
                    ->from(),
                "SELECT `users`.`id`, `name` || ' ' || `age` AS `label` FROM `users`",
            ],
            'indexed by' => [
                fn() => QueryBuilder::make('users')->select()->from()->indexedBy('users_name')->where('name', '=', 'a'),
                'SELECT * FROM `users` INDEXED BY `users_name` WHERE `users`.`name` = :param1',
                ['a'],
            ],
            'not indexed' => [
                fn() => QueryBuilder::make('users')->select()->from()->notIndexed()->where('name', '=', 'a'),
                'SELECT * FROM `users` NOT INDEXED WHERE `users`.`name` = :param1',
                ['a'],
            ],
        ];
    }

    public function testConnectionPicksTheBuilderOfItsDriver(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite is not enabled');
        }

        $connection = new Connection(new PDO('sqlite::memory:'));

        $this->assertInstanceOf(QueryBuilder::class, $connection->query('users'));
    }
}
