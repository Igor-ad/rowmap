<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Collection;

readonly class Collection implements \IteratorAggregate, \Countable, \JsonSerializable
{
    public function __construct(
        private array $items = [],
    ) {
    }

    public function all(): array
    {
        return $this->items;
    }

    public function first(): ?object
    {
        return $this->isEmpty() ? null : $this->items[array_key_first($this->items)];
    }

    public function last(): ?object
    {
        return $this->isEmpty() ? null : $this->items[array_key_last($this->items)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function pluck(string $property): array
    {
        return array_map(fn(object $model) => $model->{$property} ?? null, $this->items);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function jsonSerialize(): array
    {
        return $this->items;
    }
}
