<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\SubjectGrade;
use Gaby\Apps\Api\Career\Domain\SubjectGradeRepositoryInterface;
use PDO;

final class MysqlSubjectGradeRepository implements SubjectGradeRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?SubjectGrade
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_grades WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return SubjectGrade[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_grades WHERE subject_id = :subject_id
             ORDER BY graded_at DESC, seq DESC'
        );
        $statement->execute(['subject_id' => $subjectId]);
        $rows = $statement->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    public function save(SubjectGrade $grade): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subject_grades
                (id, subject_id, grade, graded_at, description)
             VALUES
                (:id, :subject_id, :grade, :graded_at, :description)
             ON DUPLICATE KEY UPDATE
                grade = VALUES(grade),
                graded_at = VALUES(graded_at),
                description = VALUES(description)'
        );
        $statement->execute([
            'id' => $grade->id(),
            'subject_id' => $grade->subjectId(),
            'grade' => $grade->grade(),
            'graded_at' => $grade->gradedAt(),
            'description' => $grade->description(),
        ]);

        $this->pdo->prepare('DELETE FROM subject_grade_files WHERE grade_id = :grade_id')
            ->execute(['grade_id' => $grade->id()]);

        $link = $this->pdo->prepare(
            'INSERT IGNORE INTO subject_grade_files (grade_id, file_id) VALUES (:grade_id, :file_id)'
        );

        foreach ($grade->fileIds() as $fileId) {
            $link->execute(['grade_id' => $grade->id(), 'file_id' => $fileId]);
        }
    }

    public function delete(string $id): void
    {
        $this->pdo->prepare('DELETE FROM subject_grades WHERE id = :id')->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SubjectGrade
    {
        return SubjectGrade::fromPersistence(
            (string) $row['id'],
            (string) $row['subject_id'],
            (string) $row['grade'],
            (string) $row['graded_at'],
            $row['description'] === null ? null : (string) $row['description'],
            $this->fileIdsForGrade((string) $row['id'])
        );
    }

    /**
     * @return string[]
     */
    private function fileIdsForGrade(string $gradeId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT file_id FROM subject_grade_files WHERE grade_id = :grade_id ORDER BY seq ASC'
        );
        $statement->execute(['grade_id' => $gradeId]);

        return array_map('strval', array_column($statement->fetchAll(), 'file_id'));
    }
}
