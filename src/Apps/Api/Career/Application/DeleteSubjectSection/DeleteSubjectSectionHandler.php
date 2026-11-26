<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\DeleteSubjectSection;

use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;

final class DeleteSubjectSectionHandler
{
    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    public function __construct(SubjectSectionRepositoryInterface $sections)
    {
        $this->sections = $sections;
    }

    public function handle(DeleteSubjectSectionCommand $command): void
    {
        $section = $this->sections->findById($command->sectionId);

        if ($section === null || !$section->belongsToSubject($command->subjectId)) {
            throw SubjectSectionNotFoundException::withIdForSubject(
                $command->sectionId,
                $command->subjectId
            );
        }

        $this->sections->delete($command->sectionId);
    }
}
