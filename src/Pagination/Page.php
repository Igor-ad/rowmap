<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Pagination;

use Autodoctor\Rowmap\Collection\Collection;

readonly class Page implements \JsonSerializable
{
    public function __construct(
        public Collection $items,
        public Meta $meta,
    ) {
    }

    public function jsonSerialize(): array
    {
        return ['data' => $this->items, 'meta' => $this->meta];
    }
}
