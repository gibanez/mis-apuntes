<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use PDO;

final class MysqlSubjectRepository implements SubjectRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?Subject
    {
        $statement = $this->pdo->prepare('SELECT * FROM subjects WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return Subject[]
     */
    public function findAllByCareer(string $careerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subjects
             WHERE career_id = :career_id
             ORDER BY seq ASC'
        );
        $statement->execute(['career_id' => $careerId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(Subject $subject): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subjects
                (id, career_id, name, description, semester, credits, workload_hours, status,
                 teacher_name, teacher_phone, kind)
             VALUES
                (:id, :career_id, :name, :description, :semester, :credits, :workload_hours, :status,
                 :teacher_name, :teacher_phone, :kind)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                semester = VALUES(semester),
                credits = VALUES(credits),
                workload_hours = VALUES(workload_hours),
                status = VALUES(status),
                teacher_name = VALUES(teacher_name),
                teacher_phone = VALUES(teacher_phone),
                kind = VALUES(kind)'
        );

        $statement->execute([
            'id' => $subject->id(),
            'career_id' => $subject->careerId(),
            'name' => $subject->name(),
            'description' => $subject->description(),
            'semester' => $subject->semester(),
            'credits' => $subject->credits(),
            'workload_hours' => $subject->workloadHours(),
            'status' => $subject->status(),
            'teacher_name' => $subject->teacherName(),
            'teacher_phone' => $subject->teacherPhone(),
            'kind' => $subject->kind(),
        ]);

        $this->replaceSchedules($subject);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM subjects WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function replaceSchedules(Subject $subject): void
    {
        $delete = $this->pdo->prepare('DELETE FROM subject_schedules WHERE subject_id = :subject_id');
        $delete->execute(['subject_id' => $subject->id()]);

        $insert = $this->pdo->prepare(
            'INSERT INTO subject_schedules (id, subject_id, weekday, start_time, end_time)
             VALUES (:id, :subject_id, :weekday, :start_time, :end_time)'
        );

        foreach ($subject->schedules() as $schedule) {
            $insert->execute([
                'id' => $schedule->id(),
                'subject_id' => $subject->id(),
                'weekday' => $schedule->weekday(),
                'start_time' => $schedule->startTime(),
                'end_time' => $schedule->endTime(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Subject
    {
        $statement = $this->pdo->prepare(
            'SELECT id, weekday, start_time, end_time
             FROM subject_schedules WHERE subject_id = :subject_id ORDER BY seq ASC'
        );
        $statement->execute(['subject_id' => $row['id']]);

        $scheduleRows = array_map(function (array $schedule): array {
            return [
                'id' => (string) $schedule['id'],
                'weekday' => (string) $schedule['weekday'],
                'startTime' => (string) $schedule['start_time'],
                'endTime' => (string) $schedule['end_time'],
            ];
        }, $statement->fetchAll());

        return Subject::fromPersistence(
            (string) $row['id'],
            (string) $row['career_id'],
            (string) $row['name'],
            $row['description'] === null ? null : (string) $row['description'],
            $row['semester'] === null ? null : (int) $row['semester'],
            $row['credits'] === null ? null : (int) $row['credits'],
            $row['workload_hours'] === null ? null : (int) $row['workload_hours'],
            (string) $row['status'],
            $row['teacher_name'] === null ? null : (string) $row['teacher_name'],
            $row['teacher_phone'] === null ? null : (string) $row['teacher_phone'],
            $scheduleRows,
            isset($row['kind']) ? (string) $row['kind'] : Subject::KIND_REGULAR
        );
    }
}
