<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class UpdateSubjectHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectRepositoryInterface $subjects,
        TransactionManagerInterface $transactions,
        SubjectYearGroupRepositoryInterface $groups
    ) {
        $this->careers = $careers;
        $this->subjects = $subjects;
        $this->groups = $groups;
        $this->transactions = $transactions;
    }

    public function handle(UpdateSubjectCommand $command): Subject
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $subject = $this->subjects->findById($command->subjectId);

        if ($subject === null || !$subject->belongsToCareer($command->careerId)) {
            throw SubjectNotFoundException::withIdForCareer($command->subjectId, $command->careerId);
        }

        if ($command->yearGroupId !== null) {
            $group = $this->groups->findById($command->yearGroupId);

            if ($group === null || $group->careerId() !== $command->careerId) {
                throw SubjectYearGroupNotFoundException::withIdForCareer(
                    $command->yearGroupId,
                    $command->careerId
                );
            }
        }

        $subject->updateDetails(
            $command->name,
            $command->description,
            $command->semester,
            $command->credits,
            $command->workloadHours,
            $command->status,
            $command->teacherName,
            $command->teacherPhone,
            $command->schedules,
            $command->kind,
            $command->color,
            $command->yearGroupId,
            $command->teacherEmail,
            $command->icon,
            $command->clearIcon
        );

        $this->transactions->transactional(function () use ($subject): void {
            $this->subjects->save($subject);
        });

        return $subject;
    }
}
