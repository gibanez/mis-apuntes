<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionNote;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use PDO;

final class MysqlSubjectSectionRepository implements SubjectSectionRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?SubjectSection
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_sections WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByIdOrSlug(string $idOrSlug): ?SubjectSection
    {
        return $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subject_sections WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function existsBySlugForSubject(string $slug, string $subjectId, ?string $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subject_sections WHERE slug = :slug AND subject_id = :subject_id';
        $params = ['slug' => $slug, 'subject_id' => $subjectId];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * @return SubjectSection[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_sections WHERE subject_id = :subject_id ORDER BY seq ASC'
        );
        $statement->execute(['subject_id' => $subjectId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(SubjectSection $section): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subject_sections (id, slug, subject_id, title)
             VALUES (:id, :slug, :subject_id, :title)
             ON DUPLICATE KEY UPDATE title = VALUES(title)'
        );
        $statement->execute([
            'id' => $section->id(),
            'slug' => $section->slug(),
            'subject_id' => $section->subjectId(),
            'title' => $section->title(),
        ]);

        $this->replaceNotes($section);
        $this->replaceFiles($section);
    }

    public function linkFile(string $sectionId, string $fileId): void
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO subject_section_files (section_id, file_id)
             VALUES (:section_id, :file_id)'
        );
        $statement->execute([
            'section_id' => $sectionId,
            'file_id' => $fileId,
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM subject_sections WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function replaceNotes(SubjectSection $section): void
    {
        $delete = $this->pdo->prepare('DELETE FROM subject_section_notes WHERE section_id = :section_id');
        $delete->execute(['section_id' => $section->id()]);

        $insert = $this->pdo->prepare(
            'INSERT INTO subject_section_notes (id, section_id, title, content, source)
             VALUES (:id, :section_id, :title, :content, :source)'
        );

        foreach ($section->notes() as $note) {
            $insert->execute([
                'id' => $note->id(),
                'section_id' => $section->id(),
                'title' => $note->title(),
                'content' => $note->content(),
                'source' => $note->source(),
            ]);
        }
    }

    private function replaceFiles(SubjectSection $section): void
    {
        $delete = $this->pdo->prepare('DELETE FROM subject_section_files WHERE section_id = :section_id');
        $delete->execute(['section_id' => $section->id()]);

        $insert = $this->pdo->prepare(
            'INSERT INTO subject_section_files (section_id, file_id) VALUES (:section_id, :file_id)'
        );

        foreach ($section->fileIds() as $fileId) {
            $insert->execute([
                'section_id' => $section->id(),
                'file_id' => $fileId,
            ]);
        }
    }

    private function findBySlug(string $slug): ?SubjectSection
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_sections WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SubjectSection
    {
        return SubjectSection::fromPersistence(
            (string) $row['id'],
            (string) $row['subject_id'],
            (string) $row['title'],
            $this->fileIdsFor((string) $row['id']),
            $this->noteRowsFor((string) $row['id']),
            isset($row['slug']) ? (string) $row['slug'] : null
        );
    }

    /**
     * @return string[]
     */
    private function fileIdsFor(string $sectionId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT file_id FROM subject_section_files WHERE section_id = :section_id ORDER BY seq ASC'
        );
        $statement->execute(['section_id' => $sectionId]);

        return array_map(function (array $row): string {
            return (string) $row['file_id'];
        }, $statement->fetchAll());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function noteRowsFor(string $sectionId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, title, content, source FROM subject_section_notes
             WHERE section_id = :section_id ORDER BY seq ASC'
        );
        $statement->execute(['section_id' => $sectionId]);

        return array_map(function (array $row): array {
            return [
                'id' => (string) $row['id'],
                'title' => $row['title'] === null ? null : (string) $row['title'],
                'content' => (string) $row['content'],
                'source' => $row['source'] === null ? null : (string) $row['source'],
            ];
        }, $statement->fetchAll());
    }
}
