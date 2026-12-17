<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

final class MySqlTest extends ServerTestCase
{
    protected function environmentPrefix(): string
    {
        return 'MYSQL';
    }

    protected function primaryKey(): string
    {
        return 'INT AUTO_INCREMENT PRIMARY KEY';
    }

    public function testConcatAndIndexHints(): void
    {
        $concat = $this->table()->select(['id'])->concat("name, ' ', age", 'name')->from();

        $this->assertSame(['Anna 30', 'Boris 20', 'Clara 20'], $this->names($concat));
        $this->assertCount(3, $this->names($this->users()->useIndex()));
        $this->assertCount(3, $this->names($this->users()->forceIndex('users_name')));
        $this->assertCount(3, $this->names($this->users()->ignoreIndex('users_name')));
    }
}
