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

    protected const string QUOTE = '`';

    private int $paramNumber = 0;

    private array $parts = [];

    /**
     * @param string $rawSql raw SQL the query starts with, the fluent calls continue it
     */
    public function __construct(
        protected readonly string $table,
        private readonly string $rawSql = '',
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
        $this->add(Stage::Operation, 'DELETE FROM ' . $this->quote($this->table));

        return $this;
    }

    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $direction = $this->validateDirection($direction);
        $this->addToList(Stage::Order, ' ORDER BY ', $this->column($field) . ' ' . $direction);

        return $this;
    }

    public function limit(int $limit, ?int $offset = null): self
    {
        $this->add(Stage::Limit, is_null($offset) ? " LIMIT $limit" : " LIMIT $limit OFFSET $offset");

        return $this;
    }

    public function groupBy(string $field, ?string $groupByTable = null): self
    {
        $this->addToList(Stage::Group, ' GROUP BY ', $this->column($field, $groupByTable));

        return $this;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getSql(): string
    {
        if ($this->rawSql === '') {
            $this->assertSinglesOnce();
        }

        $parts = $this->parts;
        ksort($parts);

        return $this->rawSql . implode('', array_merge(...$parts)) . ';';
    }

    protected function addParam(mixed $value): string
    {
        $placeholder = ':param' . ++$this->paramNumber;
        $this->params[] = new ParamDto($placeholder, $value);

        return $placeholder;
    }

    protected function add(Stage $stage, string $sql): void
    {
        $this->parts[$stage->value][] = $sql;
    }

    /** The first call writes the keyword (ORDER BY a), the next ones continue the list (, b) */
    protected function addToList(Stage $stage, string $keyword, string $item): void
    {
        $this->add($stage, isset($this->parts[$stage->value]) ? ', ' . $item : $keyword . $item);
    }

    /**
     * Checked when the query is assembled: SELECT, INSERT, UPDATE or DELETE, FROM and LIMIT stand once.
     * A query that starts with raw SQL is not checked, the raw part may already have them.
     */
    private function assertSinglesOnce(): void
    {
        foreach (Stage::cases() as $stage) {
            if ($stage->onceName() !== null && count($this->parts[$stage->value] ?? []) > 1) {
                throw new InvalidQueryException(
                    sprintf(
                        'A query has only one %s, it was added more than once.',
                        $stage->onceName(),
                    )
                );
            }
        }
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
                    "Unknown operator: '%s'.",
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
                    "Invalid identifier: '%s'.",
                    $name,
                )
            );
        }

        return $name;
    }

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
                    '%s() needs every row to have the columns: %s.',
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
                        "%s() found a row without the column '%s'.",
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
                    '%s() needs at least one value.',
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
                    "Unknown sort direction: '%s'.",
                    $direction,
                )
            ),
        };
    }
}
