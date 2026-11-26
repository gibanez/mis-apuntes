<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\ListSubjects;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class ListSubjectsHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectRepositoryInterface $subjects
    ) {
        $this->careers = $careers;
        $this->subjects = $subjects;
    }

    /**
     * @return \Gaby\Apps\Api\Career\Domain\Subject[]
     */
    public function handle(ListSubjectsQuery $query): array
    {
        if ($this->careers->findById($query->careerId) === null) {
            throw CareerNotFoundException::withId($query->careerId);
        }

        return $this->subjects->findAllByCareer($query->careerId);
    }
}
