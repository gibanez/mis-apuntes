<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjectSections;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;

final class ListSubjectSectionsHandler
{
    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    public function __construct(
        SubjectRepositoryInterface $subjects,
        SubjectSectionRepositoryInterface $sections
    ) {
        $this->subjects = $subjects;
        $this->sections = $sections;
    }

    /**
     * @return SubjectSection[]
     */
    public function handle(ListSubjectSectionsQuery $query): array
    {
        if ($this->subjects->findById($query->subjectId) === null) {
            throw SubjectNotFoundException::withId($query->subjectId);
        }

        return $this->sections->findAllBySubject($query->subjectId);
    }
}
