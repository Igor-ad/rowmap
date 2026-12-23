<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\Enums;

use Autodoctor\Rowmap\Enums\ComparisonOperator;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ComparisonOperatorTest extends TestCase
{
    public static function operators(): array
    {
        return [
            'equal' => ['=', ComparisonOperator::Equal],
            'not equal' => ['<>', ComparisonOperator::NotEqual],
            'not equal, the other spelling' => ['!=', ComparisonOperator::NotEqual],
            'greater' => ['>', ComparisonOperator::Greater],
            'greater or equal' => ['>=', ComparisonOperator::GreaterOrEqual],
            'less' => ['<', ComparisonOperator::Less],
            'less or equal' => ['<=', ComparisonOperator::LessOrEqual],
            'spaces around' => [' != ', ComparisonOperator::NotEqual],
        ];
    }

    #[DataProvider('operators')]
    public function testParsesTheOperator(string $written, ComparisonOperator $expected): void
    {
        $this->assertSame($expected, ComparisonOperator::parse($written));
    }

    public function testParseRejectsAnUnknownOperator(): void
    {
        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage("Unknown operator: '=='.");

        ComparisonOperator::parse('==');
    }
}
