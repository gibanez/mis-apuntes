<?php

declare(strict_types=1);

use Gaby\Apps\Api\User\Domain\UserRepositoryInterface;
use Gaby\Apps\Api\User\Infrastructure\Persistence\MysqlUserRepository;
use function DI\autowire;

return [
    UserRepositoryInterface::class => autowire(MysqlUserRepository::class),
];
