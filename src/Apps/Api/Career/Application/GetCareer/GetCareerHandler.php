<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\GetCareer;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;

final class GetCareerHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    public function __construct(CareerRepositoryInterface $careers)
    {
        $this->careers = $careers;
    }

    public function handle(GetCareerQuery $query): Career
    {
        $career = $this->careers->findById($query->id);

        if ($career === null) {
            throw CareerNotFoundException::withId($query->id);
        }

        return $career;
    }
}
