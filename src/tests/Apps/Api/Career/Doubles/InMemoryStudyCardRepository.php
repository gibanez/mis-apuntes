<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;

final class InMemoryStudyCardRepository implements StudyCardRepositoryInterface
{
    /** @var array<string, StudyCard> */
    private $cards = [];

    public function findById(string $id): ?StudyCard
    {
        return isset($this->cards[$id]) ? $this->cloneCard($this->cards[$id]) : null;
    }

    /**
     * @return StudyCard[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $result = [];

        foreach ($this->cards as $card) {
            if ($card->belongsToSubject($subjectId)) {
                $result[] = $this->cloneCard($card);
            }
        }

        return $result;
    }

    public function existsForNote(string $noteId, string $front): bool
    {
        foreach ($this->cards as $card) {
            if ($card->noteId() === $noteId && $card->front() === $front) {
                return true;
            }
        }

        return false;
    }

    public function save(StudyCard $card): void
    {
        $this->cards[$card->id()] = $this->cloneCard($card);
    }

    public function delete(string $id): void
    {
        unset($this->cards[$id]);
    }

    public function deleteByNote(string $noteId): void
    {
        foreach ($this->cards as $id => $card) {
            if ($card->noteId() === $noteId) {
                unset($this->cards[$id]);
            }
        }
    }

    public function deleteAllBySubject(string $subjectId): void
    {
        foreach ($this->cards as $id => $card) {
            if ($card->belongsToSubject($subjectId)) {
                unset($this->cards[$id]);
            }
        }
    }

    private function cloneCard(StudyCard $card): StudyCard
    {
        return StudyCard::fromPersistence(
            $card->id(),
            $card->subjectId(),
            $card->sectionId(),
            $card->noteId(),
            $card->front(),
            $card->back(),
            $card->repetitions(),
            $card->intervalDays(),
            $card->nextReviewAt(),
            $card->lastReviewedAt(),
            $card->createdAt()
        );
    }
}
