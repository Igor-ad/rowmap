<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\DTO;

use PDO;

/** A value bound to a placeholder. Immutable: everything is set on creation */
readonly class ParamDto
{
    public int $type;

    public function __construct(
        public string $param,
        public mixed $value,
    ) {
        $this->type = match (true) {
            is_int($value) => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            $value === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }
}
