<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Apps\Api\Career\Domain\StudyCardRepositoryInterface;
use PDO;

final class MysqlStudyCardRepository implements StudyCardRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?StudyCard
    {
        $statement = $this->pdo->prepare('SELECT * FROM study_cards WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return StudyCard[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM study_cards WHERE subject_id = :subject_id ORDER BY seq ASC'
        );
        $statement->execute(['subject_id' => $subjectId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function existsForNote(string $noteId, string $front): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM study_cards WHERE note_id = :note_id AND front = :front'
        );
        $statement->execute(['note_id' => $noteId, 'front' => $front]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function save(StudyCard $card): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO study_cards
                (id, subject_id, section_id, note_id, front, back, repetitions,
                 interval_days, next_review_at, last_reviewed_at, created_at)
             VALUES
                (:id, :subject_id, :section_id, :note_id, :front, :back, :repetitions,
                 :interval_days, :next_review_at, :last_reviewed_at, :created_at)
             ON DUPLICATE KEY UPDATE
                front = VALUES(front),
                back = VALUES(back),
                repetitions = VALUES(repetitions),
                interval_days = VALUES(interval_days),
                next_review_at = VALUES(next_review_at),
                last_reviewed_at = VALUES(last_reviewed_at)'
        );
        $statement->execute([
            'id' => $card->id(),
            'subject_id' => $card->subjectId(),
            'section_id' => $card->sectionId(),
            'note_id' => $card->noteId(),
            'front' => $card->front(),
            'back' => $card->back(),
            'repetitions' => $card->repetitions(),
            'interval_days' => $card->intervalDays(),
            'next_review_at' => $card->nextReviewAt(),
            'last_reviewed_at' => $card->lastReviewedAt(),
            'created_at' => $card->createdAt(),
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM study_cards WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function deleteByNote(string $noteId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM study_cards WHERE note_id = :note_id');
        $statement->execute(['note_id' => $noteId]);
    }

    public function deleteAllBySubject(string $subjectId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM study_cards WHERE subject_id = :subject_id');
        $statement->execute(['subject_id' => $subjectId]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): StudyCard
    {
        return StudyCard::fromPersistence(
            (string) $row['id'],
            (string) $row['subject_id'],
            $row['section_id'] === null ? null : (string) $row['section_id'],
            $row['note_id'] === null ? null : (string) $row['note_id'],
            (string) $row['front'],
            (string) $row['back'],
            (int) $row['repetitions'],
            (int) $row['interval_days'],
            (string) $row['next_review_at'],
            $row['last_reviewed_at'] === null ? null : (string) $row['last_reviewed_at'],
            (string) $row['created_at']
        );
    }
}
