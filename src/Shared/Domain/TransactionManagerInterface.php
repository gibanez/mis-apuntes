<?php

declare(strict_types=1);

namespace Gaby\Shared\Domain;

interface TransactionManagerInterface
{
    /**
     * Runs an operation that touches more than one aggregate atomically.
     *
     * @param callable(): mixed $operation
     * @return mixed
     */
    public function transactional(callable $operation);
}
