<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Pagination;

readonly class Meta implements \JsonSerializable
{
    public function __construct(
        public int $perPage,
        public int $count,
        public int|string|null $firstId,
        public int|string|null $lastId,
        public bool $hasNext,
        public bool $hasPrevious,
        public int|string|null $minId = null,
        public int|string|null $maxId = null,
    ) {
    }

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}
