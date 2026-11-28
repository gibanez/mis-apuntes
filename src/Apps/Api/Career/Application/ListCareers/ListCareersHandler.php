<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListCareers;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;

final class ListCareersHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    public function __construct(CareerRepositoryInterface $careers)
    {
        $this->careers = $careers;
    }

    /**
     * @return \Gaby\Apps\Api\Career\Domain\Career[]
     */
    public function handle(ListCareersQuery $query): array
    {
        return $query->userId === null
            ? $this->careers->findAll()
            : $this->careers->findAllForUser($query->userId);
    }
}
