<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Models;

use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;

/** The other side of a one to one relation: a user has one profile */
class Profile extends Model
{
    public const TABLE = 'profiles';

    protected array $fillable = ['userId', 'bio'];

    public int $id;
    public int $userId;
    public string $bio;
    public ?User $user;

    public static function relations(): array
    {
        return ['user' => new Relation(User::class, 'userId')];
    }
}
