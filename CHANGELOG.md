# Changelog

Versions follow [Semantic Versioning](https://semver.org/).

## [0.17.0]

- **Added** several aggregates and columns in one query, every aggregate takes an alias.
- **Added** `union()` and `unionAll()`.
- **Changed** `getPage(withBounds: true)` gets both bounds in one query.

## [0.16.0]

- **Added** several conditions of `ON`: the joins also take a table and a closure.
- **Added** subqueries in lists: every `*In*` method also takes a table and a closure with `select()`.
- **Fixed** `selectCount()`, `selectSum()` and the other aggregates are checked like `select()`.

## [0.15.0]

- **Added** subqueries built by the builder: every `*Exists*` method also takes a table and a closure.
- **Added** `selectDistinct()`.

## [0.14.0]

- **Added** `orNotWhere()`, `orIsNullWhere()`, `orIsNotNullWhere()`, `orInWhere()`, `orNotInWhere()`,
  `orNotBetween()`, `orNotLikeWhere()`, `andExistsWhere()`, `andNotExistsWhere()`, `orExistsWhere()`,
  `orNotExistsWhere()`.
- **Removed** `selfJoin()`: use `crossJoin('users as other')` or another join with an alias.

## [0.13.0]

- **Added** comparison of two columns: `whereColumn()`, `andWhereColumn()`, `orWhereColumn()`.

## [0.12.0]

- **Added** table aliases: `'users as u'` in `make()`, `query()` and the joins, only for `SELECT`.
- **Removed** the parameter of `from()`: the table is named in `make()`.

## [0.11.0]

- **Added** condition groups in brackets: `whereGroup()`, `andWhereGroup()`, `orWhereGroup()`.

## [0.10.1]

- **Fixed** `create()` looks the new row up by `Model::KEY`, not by `id`. A key set in the model is used as it is.
- **Fixed** `with()` adds relations to the ones already asked for instead of replacing them.
- **Fixed** an array or an object that is not `Stringable` as a value throws `InvalidQueryException`. An array used
  to be saved as the text `Array`.
- **Fixed** clauses that do not fit the query (`where()` after `insert()`, `upsert()` or `updateBatch()`, `join()`
  in `update()`, `andWhere()` without `where()` and so on) throw `InvalidQueryException`.
- **Fixed** `updateBatch()` throws on a key repeated in the rows.
- **Fixed** `orderBy()` and `limit()` in a PostgreSQL `update()` or `delete()`, and index hints in a MySQL `delete()`,
  throw `InvalidQueryException`.
- **Fixed** relations and `getModelsByIDs()` with a very long list of keys load it in several queries of 5000 values.
- **Fixed** a float is saved with all its digits, not rounded to 14.

## [0.10.0]

- `upsert()` and `upsertBatch()` in the builders, `Connection::upsertBatch()` with chunks in one transaction.
- Comparison operators are validated by the enum `ComparisonOperator`, the behaviour is the same.

## [0.9.0]

- **Changed** `getPage()` takes `direction` as the enum `SortDirection` (`Asc` or `Desc`), not a string.
- `Collection::last()`: the last item or `null`.
- **Changed** `BaseQueryBuilder::make()` no longer returns the MySQL builder: call `make()` on the builder class of
  your dialect, for example `QueryBuilder\MySQL\QueryBuilder::make()`, or use `$connection->query()`.
- `make()` returns `static`, so IDEs see the class of the dialect.

## [0.8.7]

- `Connection::transaction()`: runs a callback in a transaction, commits its changes or rolls them back.
- `Connection::beginTransaction()` returns a `Transaction` with `commit()` and `rollBack()`; nested ones are
  savepoints. `insertBatch()` and `updateBatch()` inside an open transaction use a savepoint too.
- `TransactionException` for a wrong order of ending transactions.
- `getPage()` takes `direction` (`ASC` or `DESC`).
- **Removed** `paginate()` and `paginateReverse()`: use `getPage(...)->items`, newest first with
  `direction: 'DESC'` and `afterId` instead of `beforeId`.

## [0.8.6]

- Pagination with the data about the page: `Repository::getPage()` returns `Page` with `items` and `Meta`
  (`perPage`, `count`, `firstId`, `lastId`, `hasNext`, `hasPrevious`), no `COUNT(*)`. `paginate()` and
  `paginateReverse()` stay as they were.
- `Model::KEY` (`id` by default) names the key column: pagination, `getModel()`, `getModelsByIDs()` and
  `updateBatch()` use it; the key may be text.
- `getPage(withBounds: true)` adds `minId` and `maxId` to the meta.

## [0.8.5]

- The query is assembled by parts (`Stage`): `select`, `from`, joins, conditions, `groupBy`, `having`, `orderBy` and
  `limit` end up in the order SQL needs whatever the order of the calls.
- `WHERE` always stands first, `and*` and `or*` conditions follow it in the order of the calls.
- A part that can stand only once (`SELECT`/`INSERT`/`UPDATE`/`DELETE`, `FROM`, `WHERE`, `LIMIT`) added twice throws
  `InvalidQueryException` when the SQL is assembled. A query that starts with raw SQL is not checked.
- Repeated `orderBy` and `groupBy` make a list (`ORDER BY a, b`).
- `Connection` is split into the traits `FetchesRows` and `WritesBatches`, its public API is the same.
- Index hints `ignoreIndex()` (MySQL) and `notIndexed()` (SQLite).
- PHP 8.4 or newer is required.

## [0.8.2]

- Installation with `composer require` in the README, the changelog of 0.8.1.

## [0.8.1]

- Output of the examples in `examples/output` (`show.json`, `api-users.json`), a test keeps it up to date.

## [0.8.0]

First public release, after a long development. The API may still change before 1.0.0.

- Query builders for MySQL, SQLite and PostgreSQL with value binding and name validation.
- Repositories with pagination by `id`.
- Eager loading of relations, nested ones too.
- Model collection and hidden properties in JSON.
- Package exceptions.
- Batch `insertBatch` and `updateBatch` (builder, connection and repository) with chunks and one transaction.
- Reading without models: `fetchObjects`, `fetchOne`, `fetchValue`, `fetchColumn`, `fetchKeyPair`, `fetchGrouped`, `execute`.
- The dialect is detected from the PDO driver.
- Example repositories with typical queries of an API project, tests on SQLite, MySQL and PostgreSQL.
