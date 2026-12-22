<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database;

use Autodoctor\Rowmap\Database\Concerns\FetchesRows;
use Autodoctor\Rowmap\Database\Concerns\RunsTransactions;
use Autodoctor\Rowmap\Database\Concerns\WritesBatches;
use Autodoctor\Rowmap\Database\Transaction\TransactionManager;
use Autodoctor\Rowmap\DTO\ParamDto;
use Autodoctor\Rowmap\Exception\UnsupportedDriverException;
use Autodoctor\Rowmap\QueryBuilder\MySQL\QueryBuilder as MySqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\SQLite\QueryBuilder as SqliteQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\PostgreSql\QueryBuilder as PostgreSqlQueryBuilder;
use Autodoctor\Rowmap\QueryBuilder\QueryBuilderInterface;
use PDO;
use PDOStatement;

readonly class Connection
{
    use FetchesRows;
    use RunsTransactions;
    use WritesBatches;

    private TransactionManager $transactions;

    public function __construct(private PDO $pdo)
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->transactions = new TransactionManager($pdo);
    }

    public function query(string $table, string $sql = ''): QueryBuilderInterface
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        return match ($driver) {
            'mysql' => MySqlQueryBuilder::make($table, $sql),
            'sqlite' => SqliteQueryBuilder::make($table, $sql),
            'pgsql' => PostgreSqlQueryBuilder::make($table, $sql),
            default => throw new UnsupportedDriverException(
                sprintf(
                    'Unsupported PDO driver: %s.',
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

    public function execute(QueryBuilderInterface $builder): int
    {
        return $this->run($builder)->rowCount();
    }

    public function lastInsertId(): string
    {
        return (string) $this->pdo->lastInsertId();
    }
}
