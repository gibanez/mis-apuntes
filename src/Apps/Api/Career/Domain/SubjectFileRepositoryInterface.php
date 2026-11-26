<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectFileRepositoryInterface
{
    public function findById(string $id): ?SubjectFile;

    /**
     * @return SubjectFile[]
     */
    public function findAllBySubject(string $subjectId): array;

    /**
     * @return SubjectFile[]
     */
    public function findAll(): array;

    public function save(SubjectFile $file): void;

    public function delete(string $id): void;
}
