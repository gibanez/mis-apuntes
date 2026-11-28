<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\CreateSubjectSection;

use Gaby\Apps\Api\Career\Application\SubjectSectionInput;
use Gaby\Apps\Api\Career\Domain\Slug;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Shared\Domain\TransactionManagerInterface;

final class CreateSubjectSectionHandler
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

    public function handle(CreateSubjectSectionCommand $command): SubjectSection
    {
        return $this->transactions->transactional(function () use ($command): SubjectSection {
            list($fileIds, $noteRows) = $this->input->normalize(
                $command->subjectId,
                $command->fileIds,
                $command->noteRows
            );

            $slug = Slug::unique($command->title, function (string $candidate) use ($command): bool {
                return $this->sections->existsBySlugForSubject($candidate, $command->subjectId);
            });

            $section = SubjectSection::create(
                $command->subjectId,
                $command->title,
                $fileIds,
                $noteRows,
                $slug
            );

            $this->sections->save($section);

            return $section;
        });
    }
}
