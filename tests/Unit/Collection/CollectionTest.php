<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\Collection;

use Autodoctor\Rowmap\Collection\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CollectionTest extends TestCase
{
    /** @return array<string, array{array<int|string, object>}> */
    public static function itemSets(): array
    {
        return [
            'empty' => [[]],
            'one item' => [[(object) ['id' => 1]]],
            'several items' => [[(object) ['id' => 1], (object) ['id' => 2], (object) ['id' => 3]]],
            'keys are not sequential' => [[5 => (object) ['id' => 1], 9 => (object) ['id' => 2]]],
            'string keys' => [['a' => (object) ['id' => 1]]],
        ];
    }

    #[DataProvider('itemSets')]
    public function testAllReturnsTheItemsAsTheyWereGiven(array $items): void
    {
        $this->assertSame($items, (new Collection($items))->all());
    }

    #[DataProvider('itemSets')]
    public function testIteratesWithTheKeysOfTheItems(array $items): void
    {
        $this->assertSame($items, iterator_to_array(new Collection($items)));
    }

    #[DataProvider('itemSets')]
    public function testCountsItsItems(array $items): void
    {
        $this->assertCount(count($items), new Collection($items));
    }

    #[DataProvider('itemSets')]
    public function testIsEmptyOnlyWithoutItems(array $items): void
    {
        $this->assertSame($items === [], (new Collection($items))->isEmpty());
    }

    #[DataProvider('itemSets')]
    public function testFirstIsTheItemWithTheFirstKey(array $items): void
    {
        $expected = $items === [] ? null : $items[array_key_first($items)];

        $this->assertSame($expected, (new Collection($items))->first());
    }

    #[DataProvider('itemSets')]
    public function testLastIsTheItemWithTheLastKey(array $items): void
    {
        $expected = $items === [] ? null : $items[array_key_last($items)];

        $this->assertSame($expected, (new Collection($items))->last());
    }

    public static function jsonCases(): array
    {
        return [
            'empty' => [[], '[]'],
            'items' => [[(object) ['id' => 1], (object) ['id' => 2]], '[{"id":1},{"id":2}]'],
            'several properties' => [
                [(object) ['id' => 1, 'name' => 'a', 'tag' => null]],
                '[{"id":1,"name":"a","tag":null}]',
            ],
            'keys are kept' => [[5 => (object) ['id' => 1]], '{"5":{"id":1}}'],
        ];
    }

    #[DataProvider('jsonCases')]
    public function testIsEncodedToJsonAsItsItems(array $items, string $json): void
    {
        $this->assertSame($json, json_encode(new Collection($items)));
    }

    public static function pluckCases(): array
    {
        $users = [(object) ['id' => 1, 'name' => 'Anna'], (object) ['id' => 2, 'name' => null], (object) ['id' => 3]];

        return [
            'empty collection' => [[], 'id', []],
            'every item has it' => [array_slice($users, 0, 1), 'name', ['Anna']],
            'numbers' => [$users, 'id', [1, 2, 3]],
            'null value' => [$users, 'name', ['Anna', null, null]],
            'missing property is null' => [$users, 'age', [null, null, null]],
            'keys are kept' => [[7 => $users[0], 8 => $users[1]], 'id', [7 => 1, 8 => 2]],
        ];
    }

    #[DataProvider('pluckCases')]
    public function testPluckTakesOnePropertyOfEveryItem(array $items, string $property, array $expected): void
    {
        $this->assertSame($expected, (new Collection($items))->pluck($property));
    }

    public function testDefaultCollectionIsEmpty(): void
    {
        $this->assertSame([], (new Collection())->all());
    }
}
