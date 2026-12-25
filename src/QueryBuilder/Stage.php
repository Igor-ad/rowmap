<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder;

/**
 * The parts of a query in the order they stand in SQL (the same in MySQL, SQLite and PostgreSQL). The builder keeps
 * every part under the weight of its stage and assembles the query by the weights, so the order of the calls does
 * not matter.
 */
enum Stage: int
{
    case Operation = 1; // SELECT, INSERT, UPDATE or DELETE with their columns and values
    case Columns = 2; // The columns added to the list of SELECT: selectJoin(), concat()
    case From = 3;
    case Hints = 4; // Index hints of the table of FROM
    case Join = 5;
    case Where = 6; // The first condition with WHERE
    case WhereConditions = 7; // The next conditions with AND or OR
    case Group = 8;
    case Having = 9;
    case Union = 10; // ORDER BY and LIMIT after it belong to the whole result
    case Order = 11;
    case Limit = 12; // LIMIT with OFFSET, OFFSET always follows LIMIT
    case Conflict = 13; // What UPSERT does with a row whose key exists

    public function clauseName(): string
    {
        return match ($this) {
            self::Operation => 'SELECT, INSERT, UPDATE or DELETE',
            self::Columns => 'selected columns',
            self::From => 'FROM',
            self::Hints => 'index hints',
            self::Join => 'JOIN',
            self::Where, self::WhereConditions => 'WHERE',
            self::Group => 'GROUP BY',
            self::Having => 'HAVING',
            self::Union => 'UNION',
            self::Order => 'ORDER BY',
            self::Limit => 'LIMIT',
            self::Conflict => 'UPSERT',
        };
    }

    public function onceName(): ?string
    {
        return match ($this) {
            self::Operation => 'SELECT, INSERT, UPDATE or DELETE',
            self::From => 'FROM',
            self::Where => 'WHERE',
            self::Limit => 'LIMIT',
            self::Conflict => 'UPSERT',
            default => null,
        };
    }
}
