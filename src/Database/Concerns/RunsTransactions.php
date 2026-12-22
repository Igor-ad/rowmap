<?php

declare(strict_types=1);

namespace Autodoctor\Rowmap\Database\Concerns;

use Autodoctor\Rowmap\Database\Transaction\Transaction;
use Closure;
use Throwable;

trait RunsTransactions
{
    public function beginTransaction(): Transaction
    {
        return $this->transactions->begin();
    }

    /**
     * @throws Throwable
     */
    public function transaction(Closure $callback): mixed
    {
        $transaction = $this->beginTransaction();

        try {
            $result = $callback();
            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();

            throw $exception;
        }

        return $result;
    }
}
