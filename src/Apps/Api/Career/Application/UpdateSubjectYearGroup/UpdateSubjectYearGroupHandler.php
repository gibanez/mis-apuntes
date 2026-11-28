<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectYearGroup;

use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class UpdateSubjectYearGroupHandler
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

    public function handle(UpdateSubjectYearGroupCommand $command): SubjectYearGroup
    {
        if ($this->careers->findById($command->careerId) === null) {
            throw CareerNotFoundException::withId($command->careerId);
        }

        $group = $this->groups->findById($command->groupId);

        if ($group === null || $group->careerId() !== $command->careerId) {
            throw SubjectYearGroupNotFoundException::withIdForCareer($command->groupId, $command->careerId);
        }

        $group->rename($command->name);

        $this->transactions->transactional(function () use ($group, $command): void {
            $this->groups->save($group);

            if ($command->moveSubjectsTo !== null) {
                $this->groups->moveSubjects($group->id(), $command->moveSubjectsTo);
            }
        });

        return $group;
    }
}
