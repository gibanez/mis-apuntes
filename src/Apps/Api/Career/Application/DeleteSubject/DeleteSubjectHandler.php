<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;

final class DeleteSubjectHandler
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

    public function handle(DeleteSubjectCommand $command): void
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $subject = $this->subjects->findById($command->subjectId);

        if ($subject === null || !$subject->belongsToCareer($command->careerId)) {
            throw SubjectNotFoundException::withIdForCareer($command->subjectId, $command->careerId);
        }

        $this->subjects->delete($command->subjectId);
    }
}
