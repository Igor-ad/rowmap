<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Examples\Models;

use Autodoctor\Rowmap\Model\Model;

class Role extends Model
{
    public const TABLE = 'roles';

    protected array $fillable = ['title'];

    public int $id;
    public string $title;
}
