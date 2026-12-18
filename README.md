# Rowmap

A small data mapper over PDO: a query builder, repositories, eager loading of relations and pagination. Enough to
build a simple JSON API without a framework and without a heavy ORM. Rows are mapped to plain model objects, there
is no unit of work and no change tracking.

![License MIT](https://img.shields.io/badge/License-MIT-blue)
![Supported PHP Versions](https://img.shields.io/badge/PHP-8.4,%208.5-blue)
![Databases](https://img.shields.io/badge/DB-MySQL,%20SQLite,%20PostgreSQL-blue)
![Tests coverage](https://img.shields.io/badge/Coverage-100%25-green)
![Release](https://img.shields.io/badge/Release_0.8.6-green)

- **Query builder** with a fluent syntax close to Laravel. Values are always bound as parameters, names are
  validated.
- **The order of the keywords is checked and corrected** according to the SQL syntax, whatever the order of the
  calls. Invalid combinations throw an exception. A query that starts with your own raw SQL is not checked, only the
  rest built by the builder methods is.
- **Three SQL dialects: MySQL, SQLite and PostgreSQL**, each with its own builder (quotes, `ILIKE`, index hints and
  so on). The dialect is detected from the PDO driver: pass your `PDO` to `Connection` and it picks the right
  builder, there is nothing to configure.
- **Repositories** instead of active record: a model is a plain entity, a repository reads and writes it.
- **Eager loading** of relations (nested ones too) with one query per relation, no N+1.
- **Pagination** by `id` (keyset), forward and backward.
- **Hidden properties** in JSON (passwords and so on), a typed `Collection` of models.

- **Tests cover 100% of the library code** at the moment (classes, methods and lines), and the same queries run on
  real MySQL and PostgreSQL servers.

Requires PHP 8.4 or newer (tested on 8.4 and 8.5) and PDO with the driver of your database (`pdo_mysql`,
`pdo_sqlite` or `pdo_pgsql`).

What is not here at the moment: migrations, validation, events, soft deletes, casts, change tracking, a direct
many-to-many relation (a pivot model with two relations does the job, see Relations), `upsert`, a transaction helper
(transactions are the ones of your `PDO`). If you need most of these, take a full ORM. Some of them may come in
later versions, see the [Roadmap](#roadmap).

## Installation

```bash
composer require autodoctor/rowmap
```

For development of the package itself:

```bash
composer install
composer test
```

## Quick start

A model describes a table, a repository reads and writes models. A complete example with `User` and `Post` is in
[examples](examples).

```php
use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;
use Autodoctor\Rowmap\Repository\Repository;

class User extends Model
{
    public const TABLE = 'users';

    protected array $fillable = ['name', 'password']; // inserted by create()
    protected array $hidden = ['password'];           // left out of JSON

    public int $id;
    public string $name;
    public string $password;
    public Collection $posts;                         // filled by with('posts')

    public static function relations(): array
    {
        return ['posts' => new Relation(Post::class, 'id', 'userId', many: true)];
    }
}

class UserRepository extends Repository
{
    protected string $modelClass = User::class;
}
```

```php
use Autodoctor\Rowmap\Database\Connection;

$users = new UserRepository(new Connection(new PDO($dsn, $user, $password)));

$users->getModel(1);                          // or throws ModelNotFoundException
$users->getAllModels();                       // Collection
$users->getModelsByIDs([1, 2]);
$users->with('posts.author')->getAllModels(); // relations, nested ones too
$users->paginate(perPage: 15, afterId: 30);   // the next page
$users->paginateReverse(perPage: 15);         // the newest first
$users->create($user);                        // returns the stored model
```

`Connection` switches the given `PDO` to exception error mode and picks the builder of its driver.

## A JSON API endpoint

[examples/Api/UsersEndpoint.php](examples/Api/UsersEndpoint.php) is a complete JSON API of users on top of one
repository: list with pagination and relations, show, create, update, delete, with the status codes (200, 201, 204,
400, 404, 405, 422). It knows nothing about HTTP globals, so any router can call it, and it is tested without a
server. [examples/api.php](examples/api.php) runs it on the built-in server:

```bash
php -S 127.0.0.1:8000 examples/api.php
```

```bash
curl "http://127.0.0.1:8000/users?perPage=2&with=posts"
curl -X POST http://127.0.0.1:8000/users -d '{"name":"Dan","password":"secret"}'
```

In Windows PowerShell `curl` is an alias of `Invoke-WebRequest`, which does not know `-X` and `-d`, and the quotes of
the JSON are lost. Call `curl.exe` and escape the quotes, or use `Invoke-RestMethod`:

```powershell
curl.exe "http://127.0.0.1:8000/users?perPage=2&with=posts"
curl.exe -X POST http://127.0.0.1:8000/users -d '{\"name\":\"Dan\",\"password\":\"secret\"}'
```

No PHP on your computer? Run the server and `curl` inside the test container (see Tests), both in it, because
`127.0.0.1` of a container is not the one of your computer:

```bash
docker compose exec php php -S 127.0.0.1:8000 examples/api.php
docker compose exec php curl "http://127.0.0.1:8000/users?perPage=2&with=posts"   # in a second terminal
```

The answer to `GET /users?perPage=2&with=posts` is in [examples/output/api-users.json](examples/output/api-users.json).

| Request | Answer |
|---|---|
| `GET /users?after=30&perPage=20&with=posts` | `200`, a page of users with their posts, passwords are not in the JSON |
| `GET /users/5?with=posts.author` | `200`, the user with nested relations, `404` if there is none |
| `POST /users` | `201` and the stored model with its new id, `422` if a field is missing |
| `PATCH /users/5` | `200` and the changed model |
| `DELETE /users/5` | `204` |
| an unknown name in `with` | `400` and the message of `UnknownRelationException` |

The core of it, a handler is a few lines:

```php
try {
    $users = (new UserRepository($connection))->with('posts');

    echo json_encode(['data' => $users->paginate(perPage: 20, afterId: 30)]);
    echo json_encode(['data' => $users->getModel(5)]);
} catch (ModelNotFoundException) {
    http_response_code(404);
} catch (QueryBuilderException $exception) {   // for example an unknown relation
    http_response_code(400);
}
```

## Query builder

The builder works without models too:

```php
use Autodoctor\Rowmap\QueryBuilder\BaseQueryBuilder;

$builder = BaseQueryBuilder::make('users')
    ->select(['id', 'name AS title'])->from()
    ->leftJoin('posts', 'userId', '=', 'id')
    ->where('posts.title', '!=', 'draft')
    ->orderBy('name', 'desc')
    ->limit(15);

$builder->getSql();    // SELECT `users`.`id`, `users`.`name` AS `title` FROM `users` LEFT JOIN ...
$builder->getParams(); // the values to bind
```

The query is assembled by its parts, not in the order of the calls: `select()`, `from()`, joins, conditions,
`groupBy`, `having*`, `orderBy` and `limit` end up in the order SQL needs whatever the order you call them in.
Only `and*` and `or*` conditions keep the order of their calls, `WHERE` always stands first.
Repeated `orderBy` and `groupBy` make a list (`ORDER BY a, b`). `SELECT`, `INSERT`, `UPDATE` or `DELETE`, `FROM`,
`WHERE` and `LIMIT` can stand only once, a second one throws `InvalidQueryException` when the SQL is assembled. A builder can
also start from raw SQL and continue with the fluent calls:
`$connection->query('users', 'SELECT u.* FROM users u')->limit(1)`.

### Raw SQL and the fluent syntax

A complex part of a query can be written by hand, and the builder continues after it. The raw part always
stands first, the parts of the fluent calls follow it:

```php
$builder = $connection->query(
    'users',
    'SELECT u.*, COUNT(p.id) AS total FROM users u LEFT JOIN posts p ON p.userId = u.id',
)
    ->where('u.age', '>', 18)       // a value is bound, a name is checked and quoted
    ->groupBy('id', 'u')
    ->orderBy('u.name')
    ->limit(10);

// SELECT u.*, COUNT(p.id) AS total FROM users u LEFT JOIN posts p ON p.userId = u.id
// WHERE `u`.`age` > :param1 GROUP BY `u`.`id` ORDER BY `u`.`name` ASC LIMIT 10;
```

| Where raw SQL is accepted | Example |
|---|---|
| The start of a query | `make('users', 'SELECT u.* FROM users u')` |
| The list of columns | `select('id, age + 1 AS next')` (a string is raw, an array is checked) |
| A subquery | `whereExists('SELECT 1 FROM posts WHERE posts.userId = users.id')` |
| `ALL`, `ANY` | `whereAll('id', '>', 'SELECT userId FROM posts')` |
| `CONCAT` | `concat("name, ' ', age", 'label')` |

The raw parts are not checked and not quoted: never put user input there, pass it as a value of a condition.
Quote the names yourself when the database is case sensitive (PostgreSQL). An alias of the raw part (`u`) can be
used in the names of the fluent calls (`u.age`), an alias of a column (`total`) cannot: write it in raw SQL.

### Safety

- Values of conditions, `insert` and `update` are bound as parameters.
- An empty array in `whereIn` and its variants, `insert` or `update` throws `InvalidQueryException`.
- Table, column and alias names may contain only letters, digits and `_`, otherwise `InvalidQueryException` is thrown.
- **Raw SQL is not checked:** the second argument of `make()`, a string passed to `select()`, and the subqueries of `whereExists`, `whereNotExists`, `whereAll`, `whereAny` and `concat`. Never put user input there.

## Custom query methods in repositories

A repository gets the builder with `query()`, loads models with `get()` (relations from `with()` are loaded too)
and runs anything else with the connection. The methods of the example repositories show the queries that
an API usually needs, but which methods you write depends on your project, they are not part of the library ([UserRepository](examples/Repositories/UserRepository.php),
[PostRepository](examples/Repositories/PostRepository.php)):

| Case | Method | SQL |
|---|---|---|
| One model or `null` | `findByName($name)` | `SELECT * FROM users WHERE name = :param1 LIMIT 1` |
| Does it exist | `existsByName($name)` | `SELECT COUNT(*) FROM users WHERE name = :param1` |
| By a list of values | `getByNames($names)` | `... WHERE name IN (:param1, :param2) ORDER BY id` |
| `OR` | `findByNameOrId($name, $id)` | `... WHERE name = :param1 OR id = :param2` |
| Search | `searchByName($part)`, `searchByName($part, $limit)` | `... WHERE name LIKE :param1 ORDER BY name LIMIT 10` |
| Search with chosen fields | `searchByName($part, $limit, $fields)`, for example `searchByName('an', 10, ['id', 'name'])` | `SELECT users.id, users.name FROM users WHERE name LIKE :param1 ...` |
| Newest first | `latest()`, `latest($limit)` | `SELECT * FROM posts ORDER BY id DESC LIMIT 5` |
| Range | `getBetweenIds($from, $to)` | `... WHERE id BETWEEN :param1 AND :param2` |
| Negation and `NULL` | `getNotByUser($userId)` | `... WHERE NOT userId = :param1 AND userId IS NOT NULL` |
| Subquery | `getWithoutPosts()` | `... WHERE NOT EXISTS (SELECT 1 FROM posts WHERE ...)` |
| Join | `getAuthorsOfPost($title)` | `SELECT users.id, users.name FROM users JOIN posts ON ... WHERE posts.title = :param1` |
| Groups with a condition | `getPostCounts()`, `getPostCounts($minimum)` | `... GROUP BY users.id HAVING COUNT(users.id) >= :param1` |
| Count | `countByUser($userId)` | `SELECT COUNT(*) FROM posts WHERE userId = :param1` |
| Relations inside a method | `getByUserWithAuthor($userId)` | `$this->with('author')->getByUser($userId)` |
| Update | `rename($id, $name)`, `updateTitle($id, $title)` | `UPDATE users SET name = :param1 WHERE id = :param2` |
| Delete | `deleteByIds($ids)`, `deleteByUser($userId)` | `DELETE FROM users WHERE id IN (:param1, :param2)` |

A search that returns only the fields you ask for (an alias works too, a string is a raw list). The other
properties of the models stay unset and are not in the JSON:

```php
$users->searchByName('an', limit: 10, fields: ['id', 'name']);        // [{"id":1,"name":"Anna"}]
$users->searchByName('an', fields: ['id', 'name AS title']);           // [{"id":1,"title":"Anna"}]
$users->searchByName('an', fields: 'id, UPPER(name) AS shout');        // a raw list
```

If relations are loaded with `with()`, select the keys they are built on.

For example:

```php
class UserRepository extends Repository
{
    protected string $modelClass = User::class;

    public function searchByName(string $part, int $limit = 10): Collection
    {
        $builder = $this->query()
            ->select()->from()
            ->whereLike('name', '%' . $part . '%')
            ->orderBy('name')
            ->limit($limit);

        return $this->get($builder);
    }

    public function rename(int $id, string $name): int
    {
        $builder = $this->query()
            ->update(['name' => $name])
            ->where('id', '=', $id);

        return $this->connection->run($builder)->rowCount();   // the number of changed rows
    }
}
```

Selections return a `Collection`: `all()`, `first()`, `pluck()`, `count()`, `isEmpty()`, and it works in `foreach`
and in `json_encode()`.

## Without models

Models are optional. The `Connection` runs a builder and returns the result in the shape you need, so the library
works as a plain query builder over PDO too:

```php
$connection = new Connection($pdo);

$namesQuery = $connection->query('users')->select(['id', 'name'])->from();
$idsQuery = $connection->query('users')->select(['id'])->from();
$countQuery = $connection->query('users')->selectCount()->from();

$connection->fetchAssoc($namesQuery);  // [['id' => 1, 'name' => 'Anna'], ...]
$connection->fetchColumn($idsQuery);   // [1, 2, 3]
$connection->fetchValue($countQuery);  // 3
```

| Method | Returns | PDO mode |
|---|---|---|
| `fetchModels($builder, $modelClass)` | a list of models | `FETCH_CLASS` |
| `fetchAssoc($builder)` | a list of arrays | `FETCH_ASSOC` |
| `fetchObjects($builder)` | a list of `stdClass` | `FETCH_OBJ` |
| `fetchOne($builder)` | the first row as an array, or `null` | `FETCH_ASSOC` |
| `fetchValue($builder)` | the first column of the first row, or `null` | `fetchColumn()` |
| `fetchColumn($builder)` | a list of the first column: `[1, 2, 3]` | `FETCH_COLUMN` |
| `fetchKeyPair($builder)` | `[first column => second column]`, for example `[id => name]` | `FETCH_KEY_PAIR` |
| `fetchGrouped($builder)` | rows grouped by the first column | `FETCH_GROUP \| FETCH_ASSOC` |
| `execute($builder)` | the number of affected rows of an `insert`, `update` or `delete` | `rowCount()` |

Any other mode is one call away: `run($builder)` returns the usual `PDOStatement`, so everything PDO can do
stays available:

```php
$statement = $connection->run($builder);
$statement->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$statement->fetch(PDO::FETCH_NUM);
```

Inside a repository the connection is `$this->connection`, the same methods work there.
## Batch insert and update

A loop with one query per row is slow. These methods write many rows with one query per chunk:

```php
$connection->insertBatch('posts', [
    ['userId' => 1, 'title' => 'first'],
    ['userId' => 1, 'title' => 'second'],
]);                                              // returns 2, the number of inserted rows

$connection->updateBatch('users', [
    ['id' => 1, 'name' => 'Anna Maria'],
    ['id' => 3, 'name' => 'Clara Bow'],
]);                                              // every row gets its own value, found by `id`

$users->createBatch([$first, $second]);           // the same for models of a repository
$users->updateBatch($loadedUsers);                // the key is a property of the model, `id` by default
```

| Call | SQL |
|---|---|
| `insertBatch($table, $rows, $chunkSize = 500)` | `INSERT INTO posts (userId, title) VALUES (:param1, :param2), (:param3, :param4)` |
| `updateBatch($table, $rows, $key = 'id', $chunkSize = 500)` | `UPDATE users SET name = CASE id WHEN :param1 THEN :param2 WHEN :param3 THEN :param4 ELSE name END WHERE id IN (:param5, :param6)` |

- **Chunks.** `$chunkSize` is the number of rows in one query, 500 by default. A query also never gets more than
  5000 placeholders, so wide rows go in smaller chunks automatically (PDO becomes slower and slower with every
  named placeholder: 10000 of them take about 20 times longer than 2000). The limits of the databases
  (32766 placeholders in SQLite, 65535 in PostgreSQL, the packet size in MySQL) are never reached.
- **Transaction.** All chunks are saved in one transaction: either every row or none. If a transaction is already
  open, the chunks join it, and committing or rolling back stays with you.
- **Columns.** The first row defines the columns, every other row must have exactly the same ones (the order does
  not matter). A broken row throws `InvalidQueryException` before anything is sent to the database, an empty list
  too. In `updateBatch` every row must also have the key column and at least one more.
- **`CASE`, not an upsert.** `updateBatch` is plain `UPDATE ... CASE`, the same SQL in all three databases. A row
  whose key is not found is skipped, nothing is inserted. MySQL counts only the rows that really changed.
- **Ids.** After `insertBatch` the ids of the new rows are not known, so `createBatch` returns the number of rows, not
  models. Use `create()` when you need the new model.
- **Builder.** `insertBatch($rows)` and `updateBatch($rows, $key = 'id')` are also methods of the builder when you
  need one query and your own chunks: `$connection->run($connection->query('posts')->insertBatch($rows))`.
  `updateBatch` is a complete query, no conditions are added after it.
## Relations

`new Relation(class, key of this model, key of the related one = 'id', many: false)`. A relation is declared in the
model that **has the key**, and `many` says what comes back.

| Kind | Declaration | Result |
|---|---|---|
| One to many | `new Relation(Post::class, 'id', 'userId', many: true)` in `User` | `$user->posts`, a `Collection`, empty without posts |
| Many to one | `new Relation(User::class, 'userId')` in `Post` | `$post->author`, a model or `null` |
| One to one | `new Relation(Profile::class, 'id', 'userId')` in `User`, and `new Relation(User::class, 'userId')` in `Profile` | `$user->profile` and `$profile->user`, a model or `null` |

Only these kinds are supported: one to many, many to one and one to one, all by the equality of two keys. A
polymorphic relation and a relation that declares itself as many to many do not exist, but **many to many is made of
two relations through the table of links**, and it needs nothing else: a model of that table and the relations to it.

```php
class UserRole extends Model                      // the table user_roles: id, userId, roleId
{
    public const TABLE = 'user_roles';
    protected array $fillable = ['userId', 'roleId'];

    public int $id;
    public int $userId;
    public int $roleId;
    public ?Role $role;

    public static function relations(): array
    {
        return ['role' => new Relation(Role::class, 'roleId')];     // a link belongs to one role
    }
}

// in User::relations():  'userRoles' => new Relation(UserRole::class, 'id', 'userId', many: true)

$users->with('userRoles.role')->getAllModels();   // two queries, whatever the number of users

foreach ($user->userRoles as $link) {
    echo $link->role->title;                      // the roles of the user
}
```

A repository of the links is needed only to **write** them. [UserRoleRepository](examples/Repositories/UserRoleRepository.php)
has `attach($userId, $roleId)`, `detach($userId, $roleId)` and `getRoleTitles($userId)`. The table of links has its
own `id`, because `create()` takes the new key from it. The example models are `Profile`, `Role` and `UserRole`, the
tests `RelationLoaderTest` and `UserRoleRepositoryTest` show every kind with data.

```php
$users->with('posts')->getAllModels();           // $user->posts is a Collection
$posts->with('author')->getAllModels();          // $post->author is a model or null
$users->with('posts.author.posts')->getModel(1); // as deep as needed, a query for every level
$users->with('posts', 'profile')->paginate(15);  // several relations
```

Each relation is loaded with one query, a model that is used many times is loaded once. If you do not select all
columns, include the ones the relations are built on. An unknown name throws `UnknownRelationException`.

### Columns without a property

`Model` has the `#[\AllowDynamicProperties]` attribute, so a column that the class does not declare (an alias,
a joined or a newly added column) becomes a public property without a warning. Such a property appears in
JSON unless it is listed in `$hidden`.

PHP does not let a child class remove the attribute. For a strict model add `__set()`:

```php
public function __set(string $name, mixed $value): void
{
    throw new LogicException(sprintf('%s has no property %s', static::class, $name));
}
```

## Pagination

Pagination is by `id` (keyset): the next page is "the models with `id` greater than the last one of the previous
page". This is the alternative to the classic pagination for **huge tables that change quickly**.

- **It stays fast.** A classic page (`LIMIT 20 OFFSET 1000000`) makes the database walk through a million rows and
  throw them away, and the number of pages needs `SELECT COUNT(*)` over the whole table. Both get slower with every
  added row. Here the query is `WHERE id > :last ORDER BY id LIMIT 20`: the database jumps to `:last` by the index of
  the primary key and reads 20 rows, so the time does not depend on the depth of the page or the size of the table.
  There is no query that counts the rows.
- **It is stable.** Rows added while a client reads page after page neither shift the pages nor repeat models.
- **The exact number of pages is not needed there.** On a huge table that is filled all the time the total is stale
  as soon as it is counted, so an exact count and page numbers lose their meaning. A feed, "load more" and an endless
  scroll need only "what is after this one".

The price: no jump to the page number N and no total.

The only thing to keep is the `id` of the last model of the page: a client sends it back in the next request (the
endpoint above reads it as `after`). It is the `id` of the last model you got, not the `lastInsertId()` of PDO, which
is the key that a new row got after an `INSERT`.

```php
$page = $posts->paginate(perPage: 15);                 // the first page, oldest first
$ids = $page->pluck('id');
$next = $posts->paginate(perPage: 15, afterId: end($ids));

$newest = $posts->paginateReverse(perPage: 15);        // newest first
$older = $posts->paginateReverse(15, beforeId: 120);   // models with id less than 120
```

A page shorter than `perPage` (or an empty one) is the last one. Conditions go in `filters`, they are added to
the condition on `id`:

```php
$users->paginate(15, afterId: 30, filters: [
    ['field' => 'role', 'operator' => '=', 'value' => 'admin'],
    ['field' => 'age', 'operator' => '>=', 'value' => 18],
]);
```

The default page size is `Repository::PER_PAGE` (15). It needs an `id` that grows (auto increment). Check `perPage`
that comes from a request, the endpoint above keeps it between 1 and 100. For a small table where page numbers are
wanted, write your own method with `limit($perPage, $offset)`.

### A page with the data about it

There are two kinds of pagination, choose by what you need:

| Method | Returns | When |
|---|---|---|
| `paginate()`, `paginateReverse()` | `Collection` of models | a plain page, you track the last id yourself |
| `getPage()` | `Page`: `items` and `meta` | the client needs to know if there is a next or a previous page |

`getPage($perPage, $afterId, $beforeId, $filters)` goes by the same `id`, without `COUNT(*)`. Pages always come in
ascending order of `id`: `afterId` gives the page after it, `beforeId` the page before it (do not pass both). The
cursor is a border, not a row: the row with that `id` may be deleted already, the page starts with the next one that
exists, filters included.

```php
$page = $posts->getPage(perPage: 15);
$page->items;                                   // Collection of models
$page->meta->hasNext;                           // is there a page after this one
$next = $posts->getPage(15, afterId: $page->meta->lastId);
$previous = $posts->getPage(15, beforeId: $page->meta->firstId);

json_encode($page);   // {"data": [...], "meta": {"perPage": 15, "count": 15, "firstId": 1, "lastId": 15, ...}}
```

`meta` has `perPage`, `count` (rows on this page), `firstId`, `lastId` (`null` for an empty page), `hasNext` and
`hasPrevious`. There is no total and no number of pages: they need `COUNT(*)`. One extra row is read to know
`hasNext`, and one more query by the index tells `hasPrevious`.

With `withBounds: true` the meta also has `minId` and `maxId`: the smallest and the greatest key of the rows that
match the filters (`null` when there are none). They show where the table starts and ends, for example to jump to
the start or to draw a rough scrollbar. It costs two more queries, which read the ends of the index, so it is off by
default.

The pages go by the column `Model::KEY` (`id` by default). If your table is keyed by another column, name it in the
model, next to the table. The column must be unique and sortable, better with an index (a primary or a `UNIQUE`
key), otherwise pages can lose or repeat rows. The key may be text too (a code, a UUID): the cursors are then
strings. `getModel()`, `getModelsByIDs()` and `updateBatch()` use the same key by default.

```php
class Country extends Model
{
    public const TABLE = 'countries';
    public const KEY = 'code';
}

$countries->getPage(perPage: 20, afterId: 'FR');   // the cursor is a code
```

A model that does not extend `Model` and only implements `ModelInterface` has to declare `KEY` itself.

## Method reference

| Group | Methods |
|---|---|
| Selection | `select()`, `select($fields)`<br>`selectJoin($joinTable, $field)`<br>`selectCount()`, `selectCount($field)`<br>`selectSum($field)`, `selectAvg($field)`, `selectMin($field)`, `selectMax($field)`<br>`from()`, `from($table)` |
| Conditions | `where($field, $operator, $value)`, `andWhere($field, $operator, $value)`, `orWhere($field, $operator, $value)`<br>`whereNot($field, $operator, $value)`, `andNotWhere($field, $operator, $value)` |
| Conditions with `NULL` | `whereIsNull($field)`, `whereIsNotNull($field)`<br>`andIsNullWhere($field)`, `andIsNotNullWhere($field)` |
| Conditions with a list | `whereIn($field, $params)`, `whereNotIn($field, $params)`<br>`andInWhere($field, $params)`, `andNotInWhere($field, $params)` |
| Conditions with a range | `whereBetween($field, $from, $to)`, `whereNotBetween($field, $from, $to)`<br>`andBetween($field, $from, $to)`, `andNotBetween($field, $from, $to)`, `orBetween($field, $from, $to)` |
| Conditions with a pattern | `whereLike($field, $pattern)`, `whereNotLike($field, $pattern)`<br>`andLikeWhere($field, $pattern)`, `andNotLikeWhere($field, $pattern)`, `orLikeWhere($field, $pattern)` |
| Conditions with a subquery | `whereExists($subQuery)`, `whereNotExists($subQuery)` |
| Several conditions at once | `whereMultiFilterEqual($filters)`, `andMultiFilterEqualWhere($filters)`<br>`whereMultiFilter($filters)`, `andMultiFilterWhere($filters)` |
| Joins | `join($joinTable, $joinField, $operator, $field)`<br>`leftJoin($joinTable, $joinField, $operator, $field)`<br>`rightJoin($joinTable, $joinField, $operator, $field)`<br>`crossJoin($joinTable)`, `selfJoin($tableAlias1, $tableAlias2)` |
| Grouping, order, limit | `groupBy($field)`, `groupBy($field, $groupByTable)`<br>`havingCount($field, $operator, $value)`, `havingSum($field, $operator, $value)`<br>`havingAvg($field, $operator, $value)`, `havingMin($field, $operator, $value)`, `havingMax($field, $operator, $value)`<br>`orderBy($field)`, `orderBy($field, $direction)`<br>`limit($limit)`, `limit($limit, $offset)` |
| Writing | `insert($params)`, `update($params)`, `delete()`<br>`insertBatch($rows)`, `updateBatch($rows)`, `updateBatch($rows, $key)` |
| MySQL only | `concat($subQuery)`, `concat($subQuery, $alias)`<br>`useIndex()`, `useIndex($indexField)`, `forceIndex()`, `forceIndex($indexField)`, `ignoreIndex()`, `ignoreIndex($indexField)`<br>`whereAll($field, $operator, $subQuery)`, `whereAny($field, $operator, $subQuery)` |
| SQLite only | `concat($expressions)`, `concat($expressions, $alias)`<br>`indexedBy($indexName)`, `notIndexed()` |
| PostgreSQL only | `concat($subQuery)`, `concat($subQuery, $alias)`<br>`whereAll($field, $operator, $subQuery)`, `whereAny($field, $operator, $subQuery)`<br>`whereILike($field, $pattern)`, `andILikeWhere($field, $pattern)`, `orILikeWhere($field, $pattern)` |

Where a method has a default value, both forms are shown: `select()` takes all the columns, `select($fields)` the
given ones. The parameters:

| Parameter | Meaning |
|---|---|
| `$field`, `$joinField` | a column, `'name'` or `'posts.title'` (a table or an alias, then the column); letters, digits and `_` only |
| `$operator` | `=`, `!=`, `<>`, `>`, `>=`, `<`, `<=` |
| `$value`, `$from`, `$to`, `$pattern` | a value, it is bound as a parameter: `18`, `'Anna'`, `'%an%'` |
| `$params` | a list for the `*In` methods: `[1, 2, 3]`; a map of columns for `insert` and `update`: `['name' => 'Anna']` |
| `$rows` | a list of rows for the batch methods: `[['name' => 'Anna'], ['name' => 'Boris']]` |
| `$key` | the column that finds the row in `updateBatch`: `'id'` |
| `$filters` | `['role' => 'admin', 'age' => 18]` for the `*Equal` methods, otherwise `[['field' => 'age', 'operator' => '>', 'value' => 18]]` |
| `$fields` | `'*'`, a raw list `'id, age + 1 AS next'` or an array of columns `['id', 'name AS title']` |
| `$direction` | `'ASC'` or `'DESC'` in any case |
| `$limit`, `$offset` | numbers: `limit(10)`, `limit(10, 20)` |
| `$subQuery`, `$expressions` | raw SQL, not checked: never put user input there |
| `$joinTable`, `$table`, `$groupByTable`, `$tableAlias1`, `$tableAlias2`, `$alias`, `$indexField`, `$indexName` | a name of a table, an alias or an index: letters, digits and `_` |

A condition starts with `where*`, continues with `and*` or `or*` (only the combinations of the table exist).
Comparison operators: `=`, `!=`, `<>`, `>`, `>=`, `<`, `<=`. Directions of `orderBy` are `ASC` and `DESC` in any case.

## Databases

| Database | PDO driver | Builder | Specifics |
|---|---|---|---|
| MySQL | `pdo_mysql` | `QueryBuilder\MySQL\QueryBuilder` | `useIndex`, `forceIndex`, `ignoreIndex`, `whereAll`, `whereAny`, `concat` |
| SQLite | `pdo_sqlite` | `QueryBuilder\SQLite\QueryBuilder` | `indexedBy`, `notIndexed`, `concat` with `||` |
| PostgreSQL | `pdo_pgsql` | `QueryBuilder\PostgreSql\QueryBuilder` | `whereILike`, `whereAll`, `whereAny`, `concat` |

You do not choose the dialect: `$connection->query('users')` reads the driver of the `PDO` and returns the matching
builder, and repositories use it, so the same code runs on all three databases. Another driver throws
`UnsupportedDriverException`. `BaseQueryBuilder::make()` returns the MySQL builder. `rightJoin` needs SQLite 3.39 or newer.

PostgreSQL notes:

- Names are quoted, so they are case sensitive: a column created as `userId` without quotes is stored as `userid`. Quote such names in the table definition.
- `create()` takes the new key from `lastInsertId()`, so the table needs a sequence (`serial` or `identity`) on that key.
- `LIKE` is case sensitive, use `whereILike` for a search that is not.

## Exceptions

Every exception of the package implements `QueryBuilderException`: `InvalidQueryException`, `UnknownRelationException`, `ModelNotFoundException`, `UnsupportedDriverException`. Database errors arrive as `PDOException`.

## Tests

The tests are in three directories, each one is a PHPUnit suite:

| Suite | Directory | What it needs |
|---|---|---|
| `unit` | `tests/Unit` | nothing: no database, no Docker (builders, models, collections, exceptions) |
| `feature` | `tests/Feature` | SQLite in memory, the `pdo_sqlite` extension (connection, repositories, relations, examples) |
| `integration` | `tests/Integration` | the same queries on SQLite, MySQL and PostgreSQL; the servers are used when `MYSQL_DSN` and `PGSQL_DSN` are set, otherwise their tests are skipped |

A test is skipped only when its database is not available (no `MYSQL_DSN` or `PGSQL_DSN`). In the Docker environment
below all three databases are there and nothing is skipped.

```bash
composer test:unit         # the fastest, nothing is needed
composer test:feature      # SQLite in memory
composer test:integration  # SQLite, and the servers if they are configured
composer test              # all three
composer coverage-text   # a summary in the console, needs pcov or Xdebug
composer coverage-html   # the report in public/coverage/index.html
```

The same queries are also executed on MySQL and PostgreSQL. Docker Compose starts PHP 8.4 and both servers. The PHP
container installs the dependencies and keeps running, so you run the commands in it as many times as you need
and stop everything at the end:

```bash
docker compose up php               # starts the three containers, runs the tests and shows the result
docker compose exec php composer test   # the tests once more, from a second terminal
docker compose down                 # stops and removes the containers
```

`up php` runs the tests at the start and the container stays alive after them, so it holds the terminal (Ctrl+C
leaves the containers running, `down` removes them). To get the terminal back use `docker compose up -d --wait php`,
it returns when the tests are finished, and read the result with `docker compose logs php`.

Without Docker set `MYSQL_DSN` or `PGSQL_DSN` (and `_USER`, `_PASSWORD`). The tests drop the tables
`users` and `posts`, so the database name must end with `_test`.

To see the loaded models with nested relations:

```bash
docker compose exec php php examples/show.php
```

The script keeps the tables that are in the database (the tests leave some) and creates the missing ones with
the rows of `ExampleData`, so it works on a fresh database too. The data of the containers is not kept: after
`docker compose down` the tables are created again.

What it prints is in [examples/output/show.json](examples/output/show.json); a test checks that the file matches
the real output.

Coverage report (the image has `pcov`; after a change of `docker/Dockerfile` run `docker compose build php` and
`docker compose up -d --wait php` again):

```bash
docker compose exec php composer coverage-html      # the report is in public/coverage/index.html
```

## Roadmap

Ideas for the next versions, not promises:

- `upsert`: insert or update in one query (`ON DUPLICATE KEY UPDATE` in MySQL, `ON CONFLICT` in SQLite and
  PostgreSQL), also in batches.
- A transaction helper on the connection: `$connection->transaction(fn () => ...)` with commit and rollback.
- More for pagination: a window of the neighbour pages (`12 13 14`, `8 7 6`) and a page ordered by another column
  than `id` (by a pair of the value and `id`).
- Renaming of tables: `renameTable($from, $to)` and an atomic swap of tables (`RENAME TABLE a TO b, c TO a` in MySQL,
  a transaction in PostgreSQL and SQLite), for example to replace a table with a freshly built one without downtime.
- Full-text search: `MATCH ... AGAINST` in MySQL, `fts5` in SQLite, `to_tsvector` in PostgreSQL.
- More kinds of relations and conditions on request.

The batch methods are the foundation for the first two.

## License

[MIT](LICENSE)
