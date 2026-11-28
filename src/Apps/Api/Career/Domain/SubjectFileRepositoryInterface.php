<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectFileRepositoryInterface
{
    public function findById(string $id): ?SubjectFile;

    public function findByIdForUser(string $id, string $userId): ?SubjectFile;

    /**
     * @return SubjectFile[]
     */
    public function findAllBySubject(string $subjectId): array;

    /**
     * @return SubjectFile[]
     */
    public function findAll(): array;

    /**
     * @return SubjectFile[]
     */
    public function findAllForUser(string $userId): array;

    public function save(SubjectFile $file): void;

    public function delete(string $id): void;
}
