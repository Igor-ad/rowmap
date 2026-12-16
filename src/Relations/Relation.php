<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Relations;

/** Describes one link between a model and its related model */
readonly class Relation
{
    public function __construct(
        public string $modelClass,
        public string $localKey,
        public string $relatedKey = 'id',
        public bool $many = false,
    ) {
    }
}
