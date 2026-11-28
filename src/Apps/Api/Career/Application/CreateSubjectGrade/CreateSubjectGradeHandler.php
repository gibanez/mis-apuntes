<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectGrade;

use Gaby\Apps\Api\Career\Application\SubjectGradeInput;
use Gaby\Apps\Api\Career\Domain\SubjectGrade;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class CreateSubjectGradeHandler
{
    /** @var SubjectGradeInput */
    private $input;

    /** @var SubjectGradeRepositoryInterface */
    private $grades;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        SubjectGradeInput $input,
        SubjectGradeRepositoryInterface $grades,
        TransactionManagerInterface $transactions
    ) {
        $this->input = $input;
        $this->grades = $grades;
        $this->transactions = $transactions;
    }

    public function handle(CreateSubjectGradeCommand $command): SubjectGrade
    {
        return $this->transactions->transactional(function () use ($command): SubjectGrade {
            $fileIds = $this->input->normalize($command->subjectId, $command->fileIds);

            $grade = SubjectGrade::create(
                $command->subjectId,
                $command->grade,
                $command->gradedAt,
                $command->description,
                $fileIds
            );

            $this->grades->save($grade);

            return $grade;
        });
    }
}
