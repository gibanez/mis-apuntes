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

    public function findByIdOrSlug(string $idOrSlug): ?Subject
    {
        return $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subjects WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function existsBySlugForCareer(string $slug, string $careerId, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subjects WHERE slug = :slug AND career_id = :career_id';
        $params = ['slug' => $slug, 'career_id' => $careerId];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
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
                (id, slug, career_id, year_group_id, name, description, semester, credits, workload_hours, status,
                 teacher_name, teacher_phone, teacher_email, kind, color, icon, image_path)
             VALUES
                (:id, :slug, :career_id, :year_group_id, :name, :description, :semester, :credits, :workload_hours, :status,
                 :teacher_name, :teacher_phone, :teacher_email, :kind, :color, :icon, :image_path)
             ON DUPLICATE KEY UPDATE
                slug = VALUES(slug),
                year_group_id = VALUES(year_group_id),
                name = VALUES(name),
                description = VALUES(description),
                semester = VALUES(semester),
                credits = VALUES(credits),
                workload_hours = VALUES(workload_hours),
                status = VALUES(status),
                teacher_name = VALUES(teacher_name),
                teacher_phone = VALUES(teacher_phone),
                teacher_email = VALUES(teacher_email),
                kind = VALUES(kind),
                color = VALUES(color),
                icon = VALUES(icon),
                image_path = VALUES(image_path)'
        );

        $statement->execute([
            'id' => $subject->id(),
            'slug' => $subject->slug(),
            'career_id' => $subject->careerId(),
            'year_group_id' => $subject->yearGroupId(),
            'name' => $subject->name(),
            'description' => $subject->description(),
            'semester' => $subject->semester(),
            'credits' => $subject->credits(),
            'workload_hours' => $subject->workloadHours(),
            'status' => $subject->status(),
            'teacher_name' => $subject->teacherName(),
            'teacher_phone' => $subject->teacherPhone(),
            'teacher_email' => $subject->teacherEmail(),
            'kind' => $subject->kind(),
            'color' => $subject->color(),
            'icon' => $subject->icon(),
            'image_path' => $subject->imagePath(),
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

    private function findBySlug(string $slug): ?Subject
    {
        $statement = $this->pdo->prepare('SELECT * FROM subjects WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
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
            isset($row['kind']) ? (string) $row['kind'] : Subject::KIND_REGULAR,
            isset($row['color']) ? (string) $row['color'] : Subject::DEFAULT_COLOR,
            isset($row['slug']) ? (string) $row['slug'] : null,
            isset($row['year_group_id']) && $row['year_group_id'] !== null
                ? (string) $row['year_group_id']
                : null,
            isset($row['teacher_email']) && $row['teacher_email'] !== null
                ? (string) $row['teacher_email']
                : null,
            isset($row['icon']) && $row['icon'] !== null ? (string) $row['icon'] : null,
            isset($row['image_path']) && $row['image_path'] !== null ? (string) $row['image_path'] : null
        );
    }
}
