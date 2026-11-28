<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

interface StudyCardRepositoryInterface
{
    public function findById(string $id): ?StudyCard;

    /**
     * @return StudyCard[]
     */
    public function findAllBySubject(string $subjectId): array;

    /**
     * Returns true when a card already exists for that note and front.
     */
    public function existsForNote(string $noteId, string $front): bool;

    public function save(StudyCard $card): void;

    public function delete(string $id): void;

    /**
     * Removes all cards generated from a note before it is edited/deleted.
     */
    public function deleteByNote(string $noteId): void;

    /**
     * Clears the whole subject deck before a forced regeneration.
     */
    public function deleteAllBySubject(string $subjectId): void;
}
