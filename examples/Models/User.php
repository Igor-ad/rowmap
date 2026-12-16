<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Models;

use Autodoctor\Rowmap\Collection\Collection;
use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;

class User extends Model
{
    public const TABLE = 'users';

    protected array $fillable = ['name', 'password'];
    protected array $hidden = ['password'];

    public int $id;
    public string $name;
    public string $password;
    public Collection $posts;
    public ?Profile $profile;
    public Collection $userRoles;

    public static function relations(): array
    {
        return [
            'posts' => new Relation(Post::class, 'id', 'userId', many: true),
            'profile' => new Relation(Profile::class, 'id', 'userId'),
            'userRoles' => new Relation(UserRole::class, 'id', 'userId', many: true),
        ];
    }
}
