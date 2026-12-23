<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Enums;

use Autodoctor\Rowmap\Exception\InvalidQueryException;

enum ComparisonOperator: string
{
    case Equal = '=';
    case NotEqual = '<>';
    case NotEqualAlternative = '!=';
    case Greater = '>';
    case GreaterOrEqual = '>=';
    case Less = '<';
    case LessOrEqual = '<=';

    public static function parse(string $operator): self
    {
        $parsed = self::tryFrom(trim($operator))
            ?? throw new InvalidQueryException(
                sprintf(
                    "Unknown operator: '%s'.",
                    $operator,
                )
            );

        return $parsed === self::NotEqualAlternative ? self::NotEqual : $parsed;
    }
}
