<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\Slug;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class CreateSubjectHandler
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

    public function handle(CreateSubjectCommand $command): Subject
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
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

        $slug = Slug::unique($command->name, function (string $candidate) use ($command): bool {
            return $this->subjects->existsBySlugForCareer($candidate, $command->careerId);
        });

        $subject = Subject::create(
            $command->careerId,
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
            $slug,
            $command->yearGroupId,
            $command->teacherEmail,
            $command->icon
        );

        $this->transactions->transactional(function () use ($subject): void {
            $this->subjects->save($subject);
        });

        return $subject;
    }
}
