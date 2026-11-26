<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateCareer;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;

final class UpdateCareerHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    public function __construct(CareerRepositoryInterface $careers)
    {
        $this->careers = $careers;
    }

    public function handle(UpdateCareerCommand $command): Career
    {
        $career = $this->careers->findById($command->id);

        if ($career === null) {
            throw CareerNotFoundException::withId($command->id);
        }

        $career->updateDetails(
            $command->name,
            $command->description,
            $command->durationSemesters,
            $command->status
        );
        $this->careers->save($career);

        return $career;
    }
}
