<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectYearGroup;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class DeleteSubjectYearGroupHandler
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectYearGroupRepositoryInterface $groups,
        TransactionManagerInterface $transactions
    ) {
        $this->careers = $careers;
        $this->groups = $groups;
        $this->transactions = $transactions;
    }

    public function handle(DeleteSubjectYearGroupCommand $command): void
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $group = $this->groups->findById($command->groupId);

        if ($group === null || $group->careerId() !== $command->careerId) {
            throw SubjectYearGroupNotFoundException::withIdForCareer($command->groupId, $command->careerId);
        }

        $this->transactions->transactional(function () use ($group): void {
            // The FK would set year_group_id to null, but doing it explicitly keeps
            // the in-memory doubles faithful to what SQLite/MySQL will do.
            $this->groups->clearSubjectGroup($group->id());
            $this->groups->delete($group->id());
        });
    }
}
