<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

use PDO;

/** Runs without a server, in memory */
final class SqliteTest extends IntegrationTestCase
{
    protected function createPdo(): PDO
    {
        return new PDO('sqlite::memory:');
    }

    protected function primaryKey(): string
    {
        return 'INTEGER PRIMARY KEY';
    }

    public function testNotIndexedHint(): void
    {
        $this->assertCount(3, $this->names($this->users()->notIndexed()));
    }
}
