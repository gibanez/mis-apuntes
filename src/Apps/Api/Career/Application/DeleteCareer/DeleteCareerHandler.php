<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteCareer;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;

final class DeleteCareerHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    public function __construct(CareerRepositoryInterface $careers)
    {
        $this->careers = $careers;
    }

    public function handle(DeleteCareerCommand $command): void
    {
        if ($this->careers->findById($command->id) === null) {
            throw CareerNotFoundException::withId($command->id);
        }

        // The FK from subjects.career_id uses ON DELETE CASCADE.
        $this->careers->delete($command->id);
    }
}
