<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder;

use Autodoctor\Rowmap\DTO\ParamDto;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Concerns\BaseTrait;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;

abstract class BaseQueryBuilder implements QueryBuilderInterface
{
    use BaseTrait;

    /** Quote character of names, a child class of another database overrides it */
    protected const string QUOTE = '`';

    private int $paramNumber = 0;

    public function __construct(
        protected readonly string $table,
        protected string $sql = '',
        protected array $params = [],
    ) {
        $this->identifier($table);
    }

    /** Called on this class it returns the MySQL builder, on a child class that child */
    public static function make(string $table, string $sql = ''): QueryBuilderInterface
    {
        return static::class === self::class ? new MySqlQueryBuilder($table, $sql) : new static($table, $sql);
    }

    public function delete(): self
    {
        $this->sql .= 'DELETE FROM ' . $this->quote($this->table);

        return $this;
    }

    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $direction = $this->validateDirection($direction);
        $this->sql .= ' ORDER BY ' . $this->column($field) . ' ' . $direction;

        return $this;
    }

    public function limit(int $limit, ?int $offset = null): self
    {
        $this->sql .= is_null($offset)
            ? " LIMIT $limit"
            : " LIMIT $limit OFFSET $offset";

        return $this;
    }

    public function groupBy(string $field, ?string $groupByTable = null): self
    {
        $this->sql .= ' GROUP BY ' . $this->column($field, $groupByTable);

        return $this;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getSql(): string
    {
        return $this->sql . ';';
    }

    /**
     * Stores the value under a unique placeholder and returns that placeholder.
     */
    protected function addParam(mixed $value): string
    {
        $placeholder = ':param' . ++$this->paramNumber;
        $this->params[] = new ParamDto($placeholder, $value);

        return $placeholder;
    }

    protected function validateOperator(string $operator): string
    {
        return match (trim($operator)) {
            '>' => '>',
            '>=' => '>=',
            '<' => '<',
            '<=' => '<=',
            '<>', '!=' => '<>',
            '=' => '=',
            default => throw new InvalidQueryException(
                sprintf(
                    "Unknown operator: '%s'",
                    $operator,
                )
            ),
        };
    }

    /**
     * Table, column, alias and index names cannot be bound as params, so they are checked instead.
     */
    protected function identifier(string $name): string
    {
        if (preg_match('/\A\w+\z/u', $name) !== 1) {
            throw new InvalidQueryException(
                sprintf(
                    "Invalid identifier: '%s'",
                    $name,
                )
            );
        }

        return $name;
    }

    /** Checks the name and wraps it in the quotes of the database */
    protected function quote(string $name): string
    {
        return static::QUOTE . $this->identifier($name) . static::QUOTE;
    }

    /**
     * 'name' belongs to $table (the builder's table by default), 'clients.name' names its own table.
     */
    protected function column(string $field, ?string $table = null): string
    {
        $parts = explode('.', $field, 2);
        [$table, $field] = count($parts) === 2 ? $parts : [$table ?? $this->table, $field];

        return $this->quote($table) . '.' . $this->quote($field);
    }

    /**
     * Values of the row in the order of $fields. Every row of a batch must have exactly the same columns.
     */
    protected function valuesOfRow(mixed $row, array $fields, string $method): array
    {
        if (!is_array($row) || count($row) !== count($fields)) {
            throw new InvalidQueryException(
                sprintf(
                    '%s() needs every row to have the columns: %s',
                    $method,
                    implode(', ', $fields),
                )
            );
        }

        return array_map(
            fn(string $field): mixed => array_key_exists($field, $row)
                ? $row[$field]
                : throw new InvalidQueryException(
                    sprintf(
                        "%s() found a row without the column '%s'",
                        $method,
                        $field,
                    )
                ),
            $fields,
        );
    }

    protected function assertNotEmpty(array $values, string $method): void
    {
        if ($values === []) {
            throw new InvalidQueryException(
                sprintf(
                    '%s() needs at least one value',
                    $method,
                )
            );
        }
    }

    protected function validateDirection(string $direction): string
    {
        return match (strtoupper(trim($direction))) {
            'ASC' => 'ASC',
            'DESC' => 'DESC',
            default => throw new InvalidQueryException(
                sprintf(
                    "Unknown sort direction: '%s'",
                    $direction,
                )
            ),
        };
    }
}
