<?php

declare(strict_types=1);

namespace Gaby\Shared\Infrastructure\Persistence;

use Gaby\Shared\Domain\TransactionManagerInterface;
use PDO;
use Throwable;

final class PdoTransactionManager implements TransactionManagerInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param callable(): mixed $operation
     * @return mixed
     */
    public function transactional(callable $operation)
    {
        $this->pdo->beginTransaction();

        try {
            $result = $operation();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $error) {
            $this->pdo->rollBack();

            throw $error;
        }
    }
}
