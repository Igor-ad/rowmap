<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Integration;

/** Statements that recreate the tables of the integration tests in any of the databases */
class IntegrationSchema
{
    /** {key} is the primary key of the database, {q} its quote: PostgreSQL turns unquoted camelCase into lower case */
    public const string USERS = 'CREATE TABLE users (
        id {key},
        name VARCHAR(50),
        password VARCHAR(50),
        age INT,
        {q}parentId{q} INT
    )';

    public const string POSTS = 'CREATE TABLE posts (
        id {key},
        {q}userId{q} INT,
        title VARCHAR(50)
    )';

    public const string USERS_NAME_INDEX = 'CREATE INDEX users_name ON users (name)';

    public const array DROP = ['DROP TABLE IF EXISTS users', 'DROP TABLE IF EXISTS posts'];

    /**
     * @param string $primaryKey definition of an auto increment primary key, for example "SERIAL PRIMARY KEY"
     * @return string[]
     */
    public static function statements(string $primaryKey, string $quote): array
    {
        $create = [self::USERS, self::POSTS];
        $create = array_map(fn(string $sql) => strtr($sql, ['{key}' => $primaryKey, '{q}' => $quote]), $create);

        return [...self::DROP, ...$create, self::USERS_NAME_INDEX];
    }
}
