<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests;

use PDO;

/** A PDO that reports a driver and keeps the statements instead of running them, so no server is needed */
final class DriverPdo extends PDO
{
    /** @var string[] */
    public array $statements = [];

    public function __construct(private readonly string $driver)
    {
    }

    public function getAttribute(int $attribute): mixed
    {
        return $this->driver;
    }

    public function setAttribute(int $attribute, mixed $value): bool
    {
        return true;
    }

    public function exec(string $statement): int|false
    {
        $this->statements[] = $statement;

        return 0;
    }
}
