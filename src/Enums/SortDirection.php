<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Enums;

use Autodoctor\Rowmap\Exception\InvalidQueryException;

enum SortDirection: string
{
    case Asc = 'ASC';
    case Desc = 'DESC';

    public static function parse(string $direction): self
    {
        return self::tryFrom(strtoupper(trim($direction)))
            ?? throw new InvalidQueryException(
                sprintf(
                    "Unknown sort direction: '%s'.",
                    $direction,
                )
            );
    }

    public function after(): string
    {
        return $this === self::Asc ? '>' : '<';
    }

    public function before(): string
    {
        return $this === self::Asc ? '<' : '>';
    }

    public function reverseIf(bool $condition): self
    {
        return $condition ? $this->reversed() : $this;
    }

    public function reversed(): self
    {
        return $this === self::Asc ? self::Desc : self::Asc;
    }
}
