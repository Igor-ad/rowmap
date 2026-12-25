<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

final class AggregateTest extends SharedQueryTestCase
{
    public static function queries(): array
    {
        return [
            'count all' => [fn() => self::table()->selectCount()->from(), 'SELECT COUNT(*) FROM `users`'],
            'count field' => [fn() => self::table()->selectCount('id')->from(),
                'SELECT COUNT(`users`.`id`) FROM `users`'],
            'sum' => [fn() => self::table()->selectSum('age')->from(), 'SELECT SUM(`users`.`age`) FROM `users`'],
            'avg' => [fn() => self::table()->selectAvg('age')->from(), 'SELECT AVG(`users`.`age`) FROM `users`'],
            'min' => [fn() => self::table()->selectMin('age')->from(), 'SELECT MIN(`users`.`age`) FROM `users`'],
            'max' => [fn() => self::table()->selectMax('age')->from(), 'SELECT MAX(`users`.`age`) FROM `users`'],
            'aggregates in one query' => [
                fn() => self::table()->selectMin('age', 'youngest')->selectMax('age', 'oldest')->from(),
                'SELECT MIN(`users`.`age`) AS `youngest`, MAX(`users`.`age`) AS `oldest` FROM `users`',
            ],
            'aggregates after columns' => [
                fn() => self::table()->select(['age'])->selectCount(alias: 'total')->from()->groupBy('age'),
                'SELECT `users`.`age`, COUNT(*) AS `total` FROM `users` GROUP BY `users`.`age`',
            ],
        ];
    }
}
