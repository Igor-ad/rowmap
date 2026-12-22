<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\Enums;

use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SortDirectionTest extends TestCase
{
    public static function directions(): array
    {
        return [
            'ascending' => [SortDirection::Asc, '>', '<', SortDirection::Desc],
            'descending' => [SortDirection::Desc, '<', '>', SortDirection::Asc],
        ];
    }

    public static function writtenDirections(): array
    {
        return [
            'upper case' => ['ASC', SortDirection::Asc],
            'lower case' => ['desc', SortDirection::Desc],
            'spaces around' => [' Desc ', SortDirection::Desc],
        ];
    }

    #[DataProvider('writtenDirections')]
    public function testParsesTheDirectionInAnyCase(string $written, SortDirection $expected): void
    {
        $this->assertSame($expected, SortDirection::parse($written));
    }

    public function testParseRejectsAnUnknownDirection(): void
    {
        $this->expectException(InvalidQueryException::class);
        $this->expectExceptionMessage("Unknown sort direction: 'newest'.");

        SortDirection::parse('newest');
    }

    #[DataProvider('directions')]
    public function testComparisonsFollowTheDirection(
        SortDirection $direction,
        string $after,
        string $before,
        SortDirection $reversed,
    ): void {
        $this->assertSame($after, $direction->after());
        $this->assertSame($before, $direction->before());
        $this->assertSame($reversed, $direction->reversed());
    }

    #[DataProvider('directions')]
    public function testReverseIfTurnsOverOnlyWhenAsked(
        SortDirection $direction,
        string $after,
        string $before,
        SortDirection $reversed,
    ): void
    {
        $this->assertSame($direction, $direction->reverseIf(false));
        $this->assertSame($reversed, $direction->reverseIf(true));
    }
}
