<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateCareer;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Slug;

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
        $slug = Slug::unique($command->name, function (string $candidate) use ($command): bool {
            return $this->careers->existsBySlugForUser($candidate, $command->userId);
        });

        $career = Career::create(
            $command->name,
            $command->description,
            $command->durationSemesters,
            $command->status,
            $slug,
            $command->userId
        );

        $this->careers->save($career);

        return $career;
    }
}
