<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\DTO;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use PDO;
use Stringable;

readonly class ParamDto
{
    public int $type;

    public function __construct(
        public string $param,
        public mixed $value,
    ) {
        $this->assertBindable($value);

        $this->type = $this->typeOf($value);
    }

    private function typeOf(mixed $value): int
    {
        return match (true) {
            is_int($value) => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            $value === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }

    private function assertBindable(mixed $value): void
    {
        if ($value !== null && !is_scalar($value) && !$value instanceof Stringable) {
            throw new InvalidQueryException(
                sprintf(
                    'A value must be a scalar, null or Stringable, %s given.',
                    get_debug_type($value),
                )
            );
        }
    }
}
