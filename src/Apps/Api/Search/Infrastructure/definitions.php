<?php

declare(strict_types=1);

use Gaby\Apps\Api\Search\Domain\SearchRepositoryInterface;
use Gaby\Apps\Api\Search\Infrastructure\Persistence\MysqlSearchRepository;
use function DI\autowire;

return [
    SearchRepositoryInterface::class => autowire(MysqlSearchRepository::class),
];
