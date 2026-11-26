<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubject;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class CreateSubjectHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectRepositoryInterface $subjects,
        TransactionManagerInterface $transactions
    ) {
        $this->careers = $careers;
        $this->subjects = $subjects;
        $this->transactions = $transactions;
    }

    public function handle(CreateSubjectCommand $command): Subject
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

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
            $command->kind
        );

        $this->transactions->transactional(function () use ($subject): void {
            $this->subjects->save($subject);
        });

        return $subject;
    }
}
