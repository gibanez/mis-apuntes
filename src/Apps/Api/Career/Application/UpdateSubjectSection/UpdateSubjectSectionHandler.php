<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\UpdateSubjectSection;

use Gaby\Apps\Api\Career\Application\SubjectSectionInput;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class UpdateSubjectSectionHandler
{
    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var SubjectSectionInput */
    private $input;

    /** @var TransactionManagerInterface */
    private $transactions;

    public function __construct(
        SubjectSectionRepositoryInterface $sections,
        SubjectSectionInput $input,
        TransactionManagerInterface $transactions
    ) {
        $this->sections = $sections;
        $this->input = $input;
        $this->transactions = $transactions;
    }

    public function handle(UpdateSubjectSectionCommand $command): SubjectSection
    {
        return $this->transactions->transactional(function () use ($command): SubjectSection {
            $section = $this->sections->findById($command->sectionId);

            if ($section === null || !$section->belongsToSubject($command->subjectId)) {
                throw SubjectSectionNotFoundException::withIdForSubject(
                    $command->sectionId,
                    $command->subjectId
                );
            }

            list($fileIds, $noteRows) = $this->input->normalize(
                $command->subjectId,
                $command->fileIds,
                $command->noteRows
            );

            $section->updateDetails($command->title, $fileIds, $noteRows);
            $this->sections->save($section);

            return $section;
        });
    }
}
