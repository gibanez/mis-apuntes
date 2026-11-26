<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Shared\Domain\TransactionManagerInterface;

final class ImmediateTransactionManager implements TransactionManagerInterface
{
    /**
     * @param callable(): mixed $operation
     * @return mixed
     */
    public function transactional(callable $operation)
    {
        return $operation();
    }
}
