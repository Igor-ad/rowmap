<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Models;

use Autodoctor\Rowmap\Model\Model;
use Autodoctor\Rowmap\Relations\Relation;

class Post extends Model
{
    public const TABLE = 'posts';

    protected array $fillable = ['userId', 'title'];

    public int $id;
    public int $userId;
    public string $title;
    public ?User $author;

    public static function relations(): array
    {
        return ['author' => new Relation(User::class, 'userId')];
    }
}
