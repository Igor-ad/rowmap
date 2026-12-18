<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Tests\Feature\Pagination;

use Autodoctor\Rowmap\Model\Model;

/** A table whose key is the text column `code`, not `id` */
class Country extends Model
{
    public const TABLE = 'countries';
    public const KEY = 'code';

    protected array $fillable = ['name'];

    public string $code;
    public string $name;
}
