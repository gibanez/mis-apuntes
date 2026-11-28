<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface SubjectYearGroupRepositoryInterface
{
    public function findById(string $id): ?SubjectYearGroup;

    public function findByIdOrSlug(string $idOrSlug): ?SubjectYearGroup;

    public function existsBySlug(string $careerId, string $slug, ?string $excludeId = null): bool;

    /**
     * @return SubjectYearGroup[]
     */
    public function findAllByCareer(string $careerId): array;

    public function save(SubjectYearGroup $group): void;

    public function delete(string $id): void;

    /**
     * @return string[] Subject ids that belong to the given group.
     */
    public function findSubjectIdsByGroup(string $groupId): array;

    /**
     * Used when deleting a group: subjects stay in the career, ungrouped.
     */
    public function clearSubjectGroup(string $groupId): void;

    /**
     * Reassign the subjects of a group to another group of the same career.
     */
    public function moveSubjects(string $fromGroupId, string $toGroupId): void;
}
