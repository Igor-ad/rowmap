<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

use PDO;
use RuntimeException;

/** A database server configured by environment variables. Without them the tests are skipped */
abstract class ServerTestCase extends IntegrationTestCase
{
    /** MYSQL or PGSQL: prefix of the DSN, USER and PASSWORD variables */
    abstract protected function environmentPrefix(): string;

    protected function createPdo(): PDO
    {
        $prefix = $this->environmentPrefix();
        $dsn = (string) getenv("{$prefix}_DSN");

        if ($dsn === '') {
            $this->markTestSkipped("{$prefix}_DSN is not set");
        }

        // the tests drop tables, so they must never run against a working database
        if (preg_match('/dbname=\w*_test(;|$)/', $dsn) !== 1) {
            throw new RuntimeException(
                sprintf(
                    'The database name in %s_DSN must end with _test',
                    $prefix,
                )
            );
        }

        return new PDO($dsn, (string) getenv("{$prefix}_USER"), (string) getenv("{$prefix}_PASSWORD"));
    }

    public function testQuantifiedSubQueries(): void
    {
        $quote = $this->quote();
        $userIds = "SELECT {$quote}userId$quote FROM posts";

        $this->assertSame(['Anna'], $this->names($this->users()->whereAny('id', '=', $userIds)));
        $this->assertSame(['Boris', 'Clara'], $this->names($this->users()->whereAll('id', '>', $userIds)));
    }
}
