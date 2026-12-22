<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Pagination;

use Autodoctor\Rowmap\Collection\Collection;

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

    public static function forItems(
        Collection $items,
        string $key,
        int $perPage,
        bool $hasNext,
        bool $hasPrevious,
        int|string|null $minId = null,
        int|string|null $maxId = null,
    ): self {
        return new self(
            $perPage,
            count($items),
            $items->first()?->$key,
            $items->last()?->$key,
            $hasNext,
            $hasPrevious,
            $minId,
            $maxId,
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'perPage' => $this->perPage,
            'count' => $this->count,
            'firstId' => $this->firstId,
            'lastId' => $this->lastId,
            'hasNext' => $this->hasNext,
            'hasPrevious' => $this->hasPrevious,
            'minId' => $this->minId,
            'maxId' => $this->maxId,
        ];
    }
}
