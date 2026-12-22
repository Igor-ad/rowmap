<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Transaction;

readonly class Transaction
{
    public function __construct(
        private TransactionManager $manager,
        public ?string $savepoint,
    ) {
    }

    public function commit(): void
    {
        $this->manager->commit($this);
    }

    /** Rolls back this level and the levels begun inside it */
    public function rollBack(): void
    {
        $this->manager->rollBack($this);
    }
}
