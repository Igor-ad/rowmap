<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\DTO;

use Autodoctor\Rowmap\DTO\ParamDto;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;

final class ParamDtoTest extends TestCase
{
    public static function values(): array
    {
        return [
            'integer' => [10, PDO::PARAM_INT],
            'zero' => [0, PDO::PARAM_INT],
            'negative integer' => [-5, PDO::PARAM_INT],
            'true' => [true, PDO::PARAM_BOOL],
            'false' => [false, PDO::PARAM_BOOL],
            'null' => [null, PDO::PARAM_NULL],
            'string' => ['text', PDO::PARAM_STR],
            'empty string' => ['', PDO::PARAM_STR],
            'numeric string stays a string' => ['10', PDO::PARAM_STR],
            'float is bound as a string' => [1.5, PDO::PARAM_STR],
            'stringable object' => [new class implements Stringable {
                public function __toString(): string
                {
                    return 'x';
                }
            }, PDO::PARAM_STR],
        ];
    }

    public static function rejectedValues(): array
    {
        return ['array' => [[1]], 'object' => [new stdClass()]];
    }

    #[DataProvider('rejectedValues')]
    public function testRejectsAValueThatIsNotScalar(mixed $value): void
    {
        $this->expectException(InvalidQueryException::class);

        new ParamDto(':param1', $value);
    }

    #[DataProvider('values')]
    public function testTypeIsPickedByTheValue(mixed $value, int $type): void
    {
        $param = new ParamDto(':param1', $value);

        $this->assertSame(':param1', $param->param);
        $this->assertSame($value, $param->value);
        $this->assertSame($type, $param->type);
    }
}
