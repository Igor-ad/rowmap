<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Examples;

use Autodoctor\Rowmap\Examples\Api\UsersEndpoint;
use Autodoctor\Rowmap\Tests\Feature\DatabaseTestCase;

/** The files in examples/output show what the examples print, so they must match the real output */
final class ExampleOutputTest extends DatabaseTestCase
{
    private const string OUTPUT_DIRECTORY = __DIR__ . '/../../../examples/output/';

    public function testShowOutputIsUpToDate(): void
    {
        $users = $this->users->with('posts.author')->getPage(10)->items;

        $this->assertSame(
            $this->expected('show.json'),
            json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        );
    }

    public function testApiOutputIsUpToDate(): void
    {
        [, $body] = (new UsersEndpoint($this->users))->handle(
            'GET',
            '/users',
            ['perPage' => '2', 'with' => 'posts'],
            [],
        );

        $this->assertSame($this->expected('api-users.json'), json_encode($body, JSON_PRETTY_PRINT));
    }

    private function expected(string $file): string
    {
        return trim((string) file_get_contents(self::OUTPUT_DIRECTORY . $file));
    }
}
