<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\QueryBuilder;

use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Child classes provide cases: [builder, reference SQL without ';', bound values, MySQL only syntax].
 * Reference SQL is written by hand, not copied from the builder output.
 */
abstract class QueryTestCase extends TestCase
{
    abstract public static function queries(): array;

    /** @var class-string<BaseQueryBuilder> builder that table() creates */
    protected static string $builderClass = MySqlQueryBuilder::class;

    protected static function table(string $sql = ''): QueryBuilderInterface
    {
        return self::$builderClass::make('users', $sql);
    }

    protected static function users(): QueryBuilderInterface
    {
        return self::table()->select()->from();
    }

    #[DataProvider('queries')]
    public function testBuildsQuery(Closure $build, string $sql, array $values = [], bool $mysqlOnly = false): void
    {
        $builder = $build();

        $this->assertSame("$sql;", $builder->getSql());
        $this->assertSame($values, array_column($builder->getParams(), 'value'));
    }
}
