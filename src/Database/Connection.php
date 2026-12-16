<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database;

use Autodoctor\Rowmap\Database\Concerns\FetchesRows;
use Autodoctor\Rowmap\Database\Concerns\WritesBatches;
use Autodoctor\Rowmap\DTO\ParamDto;
use Autodoctor\Rowmap\Exception\UnsupportedDriverException;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use PDO;
use PDOStatement;

/**
 * Executes built queries on a PDO connection provided by the application.
 * The reading methods (fetch*) and the batch writing are in the traits.
 */
readonly class Connection
{
    use FetchesRows;
    use WritesBatches;

    public function __construct(private PDO $pdo)
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** Returns the builder that matches the database of the connection */
    public function query(string $table, string $sql = ''): QueryBuilderInterface
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        return match ($driver) {
            'mysql' => MySqlQueryBuilder::make($table, $sql),
            'sqlite' => SqliteQueryBuilder::make($table, $sql),
            'pgsql' => PostgreSqlQueryBuilder::make($table, $sql),
            default => throw new UnsupportedDriverException(
                sprintf(
                    'Unsupported PDO driver: %s',
                    $driver,
                )
            ),
        };
    }

    public function run(QueryBuilderInterface $builder): PDOStatement
    {
        $statement = $this->pdo->prepare($builder->getSql());

        /** @var ParamDto $param */
        foreach ($builder->getParams() as $param) {
            $statement->bindValue($param->param, $param->value, $param->type);
        }

        $statement->execute();

        return $statement;
    }

    /** Runs a query that changes data and returns the number of affected rows */
    public function execute(QueryBuilderInterface $builder): int
    {
        return $this->run($builder)->rowCount();
    }

    public function lastInsertId(): string
    {
        return (string) $this->pdo->lastInsertId();
    }
}
