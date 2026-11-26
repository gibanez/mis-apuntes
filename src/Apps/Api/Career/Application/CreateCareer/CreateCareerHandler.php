<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateCareer;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;

final class CreateCareerHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    public function __construct(CareerRepositoryInterface $careers)
    {
        $this->careers = $careers;
    }

    public function handle(CreateCareerCommand $command): Career
    {
        $career = Career::create(
            $command->name,
            $command->description,
            $command->durationSemesters,
            $command->status
        );

        $this->careers->save($career);

        return $career;
    }
}
