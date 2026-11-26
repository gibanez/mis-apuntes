<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectSectionRepositoryInterface
{
    public function findById(string $id): ?SubjectSection;

    /**
     * @return SubjectSection[]
     */
    public function findAllBySubject(string $subjectId): array;

    public function save(SubjectSection $section): void;

    /**
     * Links an existing file to a section without rewriting its notes or other links.
     */
    public function linkFile(string $sectionId, string $fileId): void;

    public function delete(string $id): void;
}
