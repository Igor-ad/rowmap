<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\Exception;

use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\Exception\ModelNotFoundException;
use Autodoctor\Rowmap\Exception\QueryBuilderException;
use Autodoctor\Rowmap\Exception\TransactionException;
use Autodoctor\Rowmap\Exception\UnknownRelationException;
use Autodoctor\Rowmap\Exception\UnsupportedDriverException;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

final class ExceptionsTest extends TestCase
{
    public static function exceptions(): array
    {
        return [
            'invalid query' => [InvalidQueryException::class, InvalidArgumentException::class],
            'unknown relation' => [UnknownRelationException::class, InvalidArgumentException::class],
            'transaction' => [TransactionException::class, LogicException::class],
            'model not found' => [ModelNotFoundException::class, RuntimeException::class],
            'unsupported driver' => [UnsupportedDriverException::class, RuntimeException::class],
        ];
    }

    /**
     * @param class-string<Throwable> $class
     */
    #[DataProvider('exceptions')]
    public function testEveryExceptionHasTheCommonInterfaceAndAStandardParent(string $class, string $parent): void
    {
        $exception = new $class('message');

        $this->assertInstanceOf(QueryBuilderException::class, $exception);
        $this->assertInstanceOf($parent, $exception);
        $this->assertSame('message', $exception->getMessage());
    }
}
