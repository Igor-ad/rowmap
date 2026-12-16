<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

final class PostgreSqlTest extends ServerTestCase
{
    protected function environmentPrefix(): string
    {
        return 'PGSQL';
    }

    protected function primaryKey(): string
    {
        return 'SERIAL PRIMARY KEY';
    }

    protected function quote(): string
    {
        return '"';
    }

    public function testConcatAndCaseInsensitiveLike(): void
    {
        $concat = $this->table()->select(['id'])->concat("name, ' ', age", 'name')->from();

        $this->assertSame(['Anna 30', 'Boris 20', 'Clara 20'], $this->names($concat));
        $this->assertSame(['Boris'], $this->names($this->users()->whereILike('name', 'bo%')));
    }
}
