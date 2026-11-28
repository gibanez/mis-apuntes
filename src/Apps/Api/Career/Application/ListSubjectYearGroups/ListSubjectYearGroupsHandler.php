<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectYearGroups;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;

final class ListSubjectYearGroupsHandler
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

    /**
     * @return SubjectYearGroup[]
     */
    public function handle(ListSubjectYearGroupsQuery $query): array
    {
        if ($this->careers->findById($query->careerId) === null) {
            throw CareerNotFoundException::withId($query->careerId);
        }

        return $this->groups->findAllByCareer($query->careerId);
    }
}
