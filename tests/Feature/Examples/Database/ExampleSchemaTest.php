<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples\Database;

use Autodoctor\Rowmap\Examples\Database\ExampleSchema;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExampleSchemaTest extends TestCase
{
    /** A PDO that reports a driver and keeps the statements instead of running them, so no server is needed */
    private static function recordingPdo(string $driver): object
    {
        return new class ($driver) extends PDO {
            /** @var string[] */
            public array $statements = [];

            public function __construct(private readonly string $driver)
            {
            }

            public function getAttribute(int $attribute): mixed
            {
                return $this->driver;
            }

            public function exec(string $statement): int|false
            {
                $this->statements[] = $statement;

                return 0;
            }
        };
    }

    public static function drivers(): array
    {
        return [
            'mysql' => ['mysql', '`userId`', '"userId"'],
            'sqlite' => ['sqlite', '`userId`', '"userId"'],
            'postgresql' => ['pgsql', '"userId"', '`userId`'],
        ];
    }

    #[DataProvider('drivers')]
    public function testQuotesCamelCaseColumnsWithTheQuoteOfTheDriver(
        string $driver,
        string $used,
        string $notUsed,
    ): void {
        $pdo = self::recordingPdo($driver);

        ExampleSchema::create($pdo);

        $sql = implode("\n", $pdo->statements);
        $this->assertStringContainsString($used, $sql);
        $this->assertStringNotContainsString($notUsed, $sql);
        $this->assertStringNotContainsString('{q}', $sql);
    }

    #[DataProvider('drivers')]
    public function testCreatesEveryTableOnlyIfItIsMissing(string $driver): void
    {
        $pdo = self::recordingPdo($driver);

        ExampleSchema::create($pdo);

        $this->assertCount(count(ExampleSchema::TABLES), $pdo->statements);

        foreach ($pdo->statements as $statement) {
            $this->assertStringStartsWith('CREATE TABLE IF NOT EXISTS', $statement);
        }
    }

    public function testCanBeRunTwice(): void
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        ExampleSchema::create($pdo);
        ExampleSchema::create($pdo);

        $tables = $pdo
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['posts', 'profiles', 'roles', 'user_roles', 'users'], $tables);
    }
}
