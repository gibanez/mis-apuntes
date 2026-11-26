<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\GetSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class GetSubjectHandler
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

    public function handle(GetSubjectQuery $query): Subject
    {
        if ($this->careers->findById($query->careerId) === null) {
            throw CareerNotFoundException::withId($query->careerId);
        }

        $subject = $this->subjects->findById($query->subjectId);

        if ($subject === null || !$subject->belongsToCareer($query->careerId)) {
            throw SubjectNotFoundException::withIdForCareer($query->subjectId, $query->careerId);
        }

        return $subject;
    }
}
