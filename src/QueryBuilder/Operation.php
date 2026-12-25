<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder;

enum Operation
{
    case Select;
    case Insert;
    case Update;
    case UpdateBatch; // A complete query, it takes no clauses
    case Delete;

    public function keyword(): string
    {
        return match ($this) {
            self::Select => 'SELECT',
            self::Insert => 'INSERT',
            self::Update, self::UpdateBatch => 'UPDATE',
            self::Delete => 'DELETE',
        };
    }

    /**
     * @return Stage[]
     */
    public function clauses(): array
    {
        return match ($this) {
            self::Select => [
                Stage::Columns,
                Stage::From,
                Stage::Hints,
                Stage::Join,
                Stage::Where,
                Stage::WhereConditions,
                Stage::Group,
                Stage::Having,
                Stage::Union,
                Stage::Order,
                Stage::Limit,
            ],
            self::Insert => [Stage::Conflict],
            self::Update, self::Delete => [Stage::Where, Stage::WhereConditions, Stage::Order, Stage::Limit],
            self::UpdateBatch => [],
        };
    }
}
