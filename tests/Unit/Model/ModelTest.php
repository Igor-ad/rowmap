<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Unit\Model;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Examples\Models\Post;
use Autodoctor\Rowmap\Examples\Models\Profile;
use Autodoctor\Rowmap\Examples\Models\Role;
use Autodoctor\Rowmap\Examples\Models\User;
use Autodoctor\Rowmap\Examples\Models\UserRole;
use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModelTest extends TestCase
{
    private static function user(array $properties): User
    {
        $user = new User();

        foreach ($properties as $name => $value) {
            $user->{$name} = $value;
        }

        return $user;
    }

    private static function post(array $properties): Post
    {
        $post = new Post();

        foreach ($properties as $name => $value) {
            $post->{$name} = $value;
        }

        return $post;
    }

    public static function attributeCases(): array
    {
        return [
            'only fillable properties' => [
                fn() => self::user(['id' => 7, 'name' => 'Anna', 'password' => 'x']),
                ['name' => 'Anna', 'password' => 'x'],
            ],
            'not set properties are left out' => [
                fn() => self::user(['name' => 'Anna']),
                ['name' => 'Anna'],
            ],
            'nothing is set' => [fn() => new User(), []],
            'dynamic properties are not fillable' => [
                fn() => self::user(['name' => 'Anna', 'age' => 30]),
                ['name' => 'Anna'],
            ],
            'other model' => [
                fn() => self::post(['id' => 3, 'userId' => 2, 'title' => 'first', 'author' => null]),
                ['userId' => 2, 'title' => 'first'],
            ],
            'null value stays' => [
                fn() => self::post(['userId' => 2, 'title' => 'first']),
                ['userId' => 2, 'title' => 'first'],
            ],
        ];
    }

    #[DataProvider('attributeCases')]
    public function testAttributesToArrayHoldsFillablePropertiesOnly(Closure $model, array $expected): void
    {
        $this->assertSame($expected, $model()->attributesToArray());
    }

    public static function jsonCases(): array
    {
        return [
            'hidden property is left out' => [
                fn() => self::user(['id' => 1, 'name' => 'Anna', 'password' => 'x']),
                '{"id":1,"name":"Anna"}',
            ],
            'dynamic property is included' => [
                fn() => self::user(['id' => 1, 'name' => 'Anna', 'password' => 'x', 'age' => 30]),
                '{"id":1,"name":"Anna","age":30}',
            ],
            'not set properties are left out' => [
                fn() => self::user(['name' => 'Anna']),
                '{"name":"Anna"}',
            ],
            'model without hidden properties' => [
                fn() => self::post(['id' => 3, 'userId' => 2, 'title' => 'first']),
                '{"id":3,"userId":2,"title":"first"}',
            ],
            'nested models' => [
                fn() => self::user([
                    'id' => 1,
                    'name' => 'Anna',
                    'password' => 'x',
                    'posts' => new Collection([
                        self::post(['id' => 3, 'userId' => 1, 'title' => 't', 'author' => null]),
                    ]),
                ]),
                '{"id":1,"name":"Anna","posts":[{"id":3,"userId":1,"title":"t","author":null}]}',
            ],
            'configuration is never included' => [
                fn() => new User(),
                '[]',
            ],
        ];
    }

    #[DataProvider('jsonCases')]
    public function testJsonHasNoHiddenPropertiesAndNoConfiguration(Closure $model, string $json): void
    {
        $this->assertSame($json, json_encode($model()));
    }

    public static function relationCases(): array
    {
        return [
            'has many' => [User::class, 'posts', new Relation(Post::class, 'id', 'userId', many: true)],
            'many to one' => [Post::class, 'author', new Relation(User::class, 'userId')],
            'one to one' => [User::class, 'profile', new Relation(Profile::class, 'id', 'userId')],
            'one to one, the other side' => [Profile::class, 'user', new Relation(User::class, 'userId')],
            'has many links' => [User::class, 'userRoles', new Relation(UserRole::class, 'id', 'userId', many: true)],
            'link to a role' => [UserRole::class, 'role', new Relation(Role::class, 'roleId')],
        ];
    }

    #[DataProvider('relationCases')]
    public function testDescribesItsRelations(string $model, string $name, Relation $expected): void
    {
        $this->assertEquals($expected, $model::relations()[$name]);
    }

    public static function namesOfRelations(): array
    {
        return [
            'user' => [User::class, ['posts', 'profile', 'userRoles']],
            'post' => [Post::class, ['author']],
            'profile' => [Profile::class, ['user']],
            'link' => [UserRole::class, ['user', 'role']],
            'role' => [Role::class, []],
        ];
    }

    #[DataProvider('namesOfRelations')]
    public function testHasExactlyTheDeclaredRelations(string $model, array $names): void
    {
        $this->assertSame($names, array_keys($model::relations()));
    }

    public function testModelHasNoRelationsByDefault(): void
    {
        $model = new class extends Model {
        };

        $this->assertSame([], $model::relations());
    }
}
