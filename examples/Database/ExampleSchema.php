<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Database;

use PDO;

/**
 * Tables of the example models. {q} is the quote of the names: PostgreSQL turns unquoted camelCase into
 * lower case, so `userId` has to be created quoted, as the builder quotes it in the queries.
 */
class ExampleSchema
{
    public const string USERS = 'CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY,
        name TEXT,
        password TEXT
    )';

    public const string POSTS = 'CREATE TABLE IF NOT EXISTS posts (
        id INTEGER PRIMARY KEY,
        {q}userId{q} INTEGER,
        title TEXT
    )';

    public const string PROFILES = 'CREATE TABLE IF NOT EXISTS profiles (
        id INTEGER PRIMARY KEY,
        {q}userId{q} INTEGER,
        bio TEXT
    )';

    public const string ROLES = 'CREATE TABLE IF NOT EXISTS roles (
        id INTEGER PRIMARY KEY,
        title TEXT
    )';

    /** The links between users and roles */
    public const string USER_ROLES = 'CREATE TABLE IF NOT EXISTS user_roles (
        id INTEGER PRIMARY KEY,
        {q}userId{q} INTEGER,
        {q}roleId{q} INTEGER
    )';

    public const array TABLES = [self::USERS, self::POSTS, self::PROFILES, self::ROLES, self::USER_ROLES];

    /** Creates the tables that do not exist yet, in SQLite, MySQL or PostgreSQL */
    public static function create(PDO $pdo): void
    {
        $quote = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? '"' : '`';

        foreach (self::TABLES as $statement) {
            $pdo->exec(strtr($statement, ['{q}' => $quote]));
        }
    }
}
