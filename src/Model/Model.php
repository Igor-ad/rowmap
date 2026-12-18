<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Model;

use Autodoctor\Rowmap\Relations\Relation;

/**
 * Columns without a declared property (aliases, joined or new columns) become dynamic properties.
 * The attribute is inherited; for a strict model add __set() that throws.
 */
#[\AllowDynamicProperties]
abstract class Model implements ModelInterface
{
    /** The unique, sortable column of the table: pages go by it and models are found by it */
    public const KEY = 'id';

    protected array $fillable = [];

    protected array $hidden = [];

    /** @return array<string, Relation> */
    public static function relations(): array
    {
        return [];
    }

    public function attributesToArray(): array
    {
        return array_intersect_key(get_object_vars($this), array_flip($this->fillable));
    }

    public function jsonSerialize(): array
    {
        return array_diff_key(get_object_vars($this), array_flip(['fillable', 'hidden', ...$this->hidden]));
    }
}
