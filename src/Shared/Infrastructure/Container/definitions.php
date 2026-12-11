<?php

declare(strict_types=1);

use Gaby\Shared\Domain\TransactionManagerInterface;
use Gaby\Shared\Infrastructure\Persistence\PdoTransactionManager;
use Gaby\Shared\Persistence\DatabaseConnection;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseFactoryInterface;
use function DI\autowire;
use function DI\factory;

return [
    \PDO::class => factory(function (): \PDO {
        return DatabaseConnection::create();
    }),
    ResponseFactoryInterface::class => factory(function (): ResponseFactoryInterface {
        return new Psr17Factory();
    }),
    TransactionManagerInterface::class => autowire(PdoTransactionManager::class),
];
