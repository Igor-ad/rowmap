<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\QueryBuilder;

use Autodoctor\Rowmap\DTO\ParamDto;
use Autodoctor\Rowmap\Enums\ComparisonOperator;
use Autodoctor\Rowmap\Enums\SortDirection;
use Autodoctor\Rowmap\Exception\InvalidQueryException;
use Autodoctor\Rowmap\QueryBuilder\Concerns\BaseTrait;
use Closure;

abstract class BaseQueryBuilder implements QueryBuilderInterface
{
    use BaseTrait;

    protected const string QUOTE = '`';

    private int $paramNumber = 0;

    private array $parts = [];

    /** @var array<array{string, string}> the field and the direction */
    private array $order = [];

    private ?Operation $operation = null;

    /** @var Stage[] */
    private array $clauses = [];

    protected readonly string $table;

    protected readonly ?string $alias;

    /**
     * @param ParamDTO[] $params
     */
    public function __construct(
        private readonly string $tableReference,
        private readonly string $rawSql = '',
        protected array $params = [],
    ) {
        [$this->table, $this->alias] = $this->parseTable($tableReference);
    }

    public static function make(string $table, string $sql = ''): static
    {
        return new static($table, $sql);
    }

    public function delete(): self
    {
        $this->addOperation(Operation::Delete, 'DELETE FROM ' . $this->quote($this->table));

        return $this;
    }

    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $direction = SortDirection::parse($direction)->value;
        $this->order[] = [$field, $direction];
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
            $this->assertClausesFit();
        }

        $parts = $this->parts;

        if (isset($parts[Stage::Union->value], $parts[Stage::Order->value])) {
            $parts[Stage::Order->value] = [$this->orderOfResult()];
        }

        ksort($parts);

        return $this->rawSql . implode('', array_merge(...$parts)) . ';';
    }

    /** MySQL and PostgreSQL do not know the tables of the selects after UNION, only the columns of the result */
    private function orderOfResult(): string
    {
        $items = array_map(
            function (array $item): string {
                [$field, $direction] = $item;

                if (str_contains($field, '.')) {
                    throw new InvalidQueryException(
                        sprintf(
                            "ORDER BY after UNION takes a column of the result without a table, '%s' given.",
                            $field,
                        )
                    );
                }

                return $this->quote($field) . ' ' . $direction;
            },
            $this->order,
        );

        return ' ORDER BY ' . implode(', ', $items);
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

    protected function addOperation(Operation $operation, string $sql): void
    {
        if ($this->alias !== null && $operation !== Operation::Select) {
            throw new InvalidQueryException(
                sprintf(
                    'A table alias works only with SELECT, the %s query cannot have it.',
                    $operation->keyword(),
                )
            );
        }

        $this->operation = $operation;
        $this->clauses = $this->clausesOf($operation);
        $this->add(Stage::Operation, $sql);
    }

    /** @return Stage[] */
    protected function clausesOf(Operation $operation): array
    {
        return $operation->clauses();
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

    private function assertClausesFit(): void
    {
        if (isset($this->parts[Stage::WhereConditions->value]) && !isset($this->parts[Stage::Where->value])) {
            throw new InvalidQueryException('A condition with AND or OR needs a WHERE condition before it.');
        }

        foreach (Stage::cases() as $stage) {
            if ($stage === Stage::Operation || !isset($this->parts[$stage->value])) {
                continue;
            }

            if ($this->operation === null && $stage === Stage::Columns) {
                throw new InvalidQueryException('selectJoin() and concat() need select().');
            }

            if ($this->operation !== null && !in_array($stage, $this->clauses, true)) {
                throw new InvalidQueryException(
                    sprintf(
                        'The %s query cannot have %s here.',
                        $this->operation->keyword(),
                        $stage->clauseName(),
                    )
                );
            }
        }
    }

    protected function validateOperator(string $operator): string
    {
        return ComparisonOperator::parse($operator)->value;
    }

    protected function group(Stage $stage, string $keyword, Closure $conditions): void
    {
        $this->add(
            $stage,
            sprintf(
                ' %s (%s)',
                $keyword,
                $this->conditionsSql($this->tableReference, $conditions),
            ),
        );
    }

    /** The conditions of the closure without the leading WHERE */
    protected function conditionsSql(string $tableReference, Closure $conditions): string
    {
        $builder = $this->nested($tableReference);
        $conditions($builder);
        $sql = $builder->groupSql();
        $this->takeParamsOf($builder);

        return $sql;
    }

    protected function subQuery(string $tableReference, Closure $conditions): string
    {
        $subQuery = $this->nested($tableReference);
        $subQuery->select('1')->from();
        $conditions($subQuery);

        return $this->embed($subQuery);
    }

    protected function selectingSubQuery(string $tableReference, Closure $select): string
    {
        $subQuery = $this->nested($tableReference);
        $subQuery->from();
        $select($subQuery);

        if ($subQuery->operation !== Operation::Select) {
            throw new InvalidQueryException('A subquery in a list needs select().');
        }

        return $this->embed($subQuery);
    }

    protected function unionMember(string $tableReference, Closure $select): string
    {
        $member = $this->nested($tableReference);
        $member->from();
        $select($member);

        if ($member->operation !== Operation::Select) {
            throw new InvalidQueryException('A select of a union needs select().');
        }

        foreach ([Stage::Union, Stage::Order, Stage::Limit] as $stage) {
            if (isset($member->parts[$stage->value])) {
                throw new InvalidQueryException(
                    sprintf(
                        'A select of a union cannot have %s, add it to the main query.',
                        $stage->clauseName(),
                    )
                );
            }
        }

        return $this->embed($member);
    }

    private function embed(self $subQuery): string
    {
        $sql = substr($subQuery->getSql(), 0, -strlen(';'));
        $this->takeParamsOf($subQuery);

        return $sql;
    }

    /** A builder whose placeholders go on from the ones of this query */
    private function nested(string $tableReference): static
    {
        $builder = new static($tableReference);
        $builder->paramNumber = $this->paramNumber;

        return $builder;
    }

    private function takeParamsOf(self $builder): void
    {
        $this->paramNumber = $builder->paramNumber;
        $this->params = [...$this->params, ...$builder->params];
    }

    private function groupSql(): string
    {
        foreach (Stage::cases() as $stage) {
            if ($stage !== Stage::Where && $stage !== Stage::WhereConditions && isset($this->parts[$stage->value])) {
                throw new InvalidQueryException(
                    sprintf(
                        'A group takes only conditions, it cannot have %s.',
                        $stage->clauseName(),
                    )
                );
            }
        }

        if ($this->parts === []) {
            throw new InvalidQueryException('A group needs at least one condition.');
        }

        $this->assertSinglesOnce();
        $this->assertClausesFit();
        ksort($this->parts);

        return substr(implode('', array_merge(...$this->parts)), strlen(' WHERE '));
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
     * @return array{string, ?string} the name and the alias: 'users' or 'users as u'
     */
    protected function parseTable(string $reference): array
    {
        [$name, $alias] = preg_split('/\s+as\s+/i', $reference, 2) + [1 => null];

        return [$this->identifier($name), $alias === null ? null : $this->identifier($alias)];
    }

    protected function quoteTable(string $name, ?string $alias): string
    {
        return $this->quote($name) . ($alias === null ? '' : ' AS ' . $this->quote($alias));
    }

    /**
     * 'name' belongs to $table (the builder's table or its alias by default), 'posts.title' names its own table.
     */
    protected function column(string $field, ?string $table = null): string
    {
        $parts = explode('.', $field, 2);
        [$table, $field] = count($parts) === 2 ? $parts : [$table ?? $this->alias ?? $this->table, $field];

        return $this->quote($table) . '.' . $this->quote($field);
    }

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
}
