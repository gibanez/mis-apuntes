<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectYearGroup;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Slug;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;

final class CreateSubjectYearGroupHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectYearGroupRepositoryInterface $groups
    ) {
        $this->careers = $careers;
        $this->groups = $groups;
    }

    public function handle(CreateSubjectYearGroupCommand $command): SubjectYearGroup
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $slug = Slug::unique($command->name, function (string $candidate) use ($command): bool {
            return $this->groups->existsBySlug($command->careerId, $candidate);
        });

        $group = SubjectYearGroup::create($command->careerId, $command->name, $slug);
        $this->groups->save($group);

        return $group;
    }
}
