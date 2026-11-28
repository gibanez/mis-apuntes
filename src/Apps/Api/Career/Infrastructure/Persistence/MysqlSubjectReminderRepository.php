<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Apps\Api\Career\Domain\SubjectReminderRepositoryInterface;
use PDO;

final class MysqlSubjectReminderRepository implements SubjectReminderRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?SubjectReminder
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_reminders WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return SubjectReminder[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_reminders WHERE subject_id = :subject_id
             ORDER BY due_date ASC, seq ASC'
        );
        $statement->execute(['subject_id' => $subjectId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(SubjectReminder $reminder): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subject_reminders
                (id, subject_id, type, title, description, due_date, due_time, grade)
             VALUES
                (:id, :subject_id, :type, :title, :description, :due_date, :due_time, :grade)
             ON DUPLICATE KEY UPDATE
                type = VALUES(type),
                title = VALUES(title),
                description = VALUES(description),
                due_date = VALUES(due_date),
                due_time = VALUES(due_time),
                grade = VALUES(grade)'
        );
        $statement->execute([
            'id' => $reminder->id(),
            'subject_id' => $reminder->subjectId(),
            'type' => $reminder->type(),
            'title' => $reminder->title(),
            'description' => $reminder->description(),
            'due_date' => $reminder->dueDate(),
            'due_time' => $reminder->dueTime(),
            'grade' => $reminder->grade(),
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM subject_reminders WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SubjectReminder
    {
        return SubjectReminder::fromPersistence(
            (string) $row['id'],
            (string) $row['subject_id'],
            (string) $row['type'],
            (string) $row['title'],
            $row['description'] === null ? null : (string) $row['description'],
            (string) $row['due_date'],
            $row['due_time'] === null ? null : (string) $row['due_time'],
            $row['grade'] === null ? null : (string) $row['grade']
        );
    }
}
