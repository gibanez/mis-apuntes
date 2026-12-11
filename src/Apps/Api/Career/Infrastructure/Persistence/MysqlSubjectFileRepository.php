<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Persistence;

use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use PDO;

final class MysqlSubjectFileRepository implements SubjectFileRepositoryInterface
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(string $id): ?SubjectFile
    {
        $statement = $this->pdo->prepare('SELECT * FROM subject_files WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findByIdForUser(string $id, string $userId): ?SubjectFile
    {
        $statement = $this->pdo->prepare(
            'SELECT f.* FROM subject_files f
                JOIN subjects s ON s.id = f.subject_id
                JOIN careers c ON c.id = s.career_id
             WHERE f.id = :id AND c.user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @return SubjectFile[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM subject_files WHERE subject_id = :subject_id ORDER BY seq ASC'
        );
        $statement->execute(['subject_id' => $subjectId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    /**
     * @return SubjectFile[]
     */
    public function findAll(): array
    {
        $statement = $this->pdo->query('SELECT * FROM subject_files ORDER BY seq ASC');

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    /**
     * @return SubjectFile[]
     */
    public function findAllForUser(string $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT f.* FROM subject_files f
                JOIN subjects s ON s.id = f.subject_id
                JOIN careers c ON c.id = s.career_id
             WHERE c.user_id = :user_id
             ORDER BY f.seq ASC'
        );
        $statement->execute(['user_id' => $userId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function save(SubjectFile $file): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO subject_files
                (id, subject_id, original_name, stored_path, pdf_path, mime_type, size_bytes, ocr_text,
                 ai_markdown, ai_markdown_status, ai_markdown_error)
             VALUES
                (:id, :subject_id, :original_name, :stored_path, :pdf_path, :mime_type, :size_bytes, :ocr_text,
                 :ai_markdown, :ai_markdown_status, :ai_markdown_error)
             ON DUPLICATE KEY UPDATE
                original_name = VALUES(original_name),
                stored_path = VALUES(stored_path),
                pdf_path = VALUES(pdf_path),
                mime_type = VALUES(mime_type),
                size_bytes = VALUES(size_bytes),
                ocr_text = VALUES(ocr_text),
                ai_markdown = VALUES(ai_markdown),
                ai_markdown_status = VALUES(ai_markdown_status),
                ai_markdown_error = VALUES(ai_markdown_error)'
        );

        $statement->execute([
            'id' => $file->id(),
            'subject_id' => $file->subjectId(),
            'original_name' => $file->originalName(),
            'stored_path' => $file->path(),
            'pdf_path' => $file->pdfPath(),
            'mime_type' => $file->mimeType(),
            'size_bytes' => $file->sizeBytes(),
            'ocr_text' => $file->ocrText(),
            'ai_markdown' => $file->aiMarkdown(),
            'ai_markdown_status' => $file->aiMarkdownStatus(),
            'ai_markdown_error' => $file->aiMarkdownError(),
        ]);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM subject_files WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): SubjectFile
    {
        return SubjectFile::fromPersistence(
            (string) $row['id'],
            (string) $row['subject_id'],
            (string) $row['original_name'],
            (string) $row['stored_path'],
            (string) $row['mime_type'],
            (int) $row['size_bytes'],
            isset($row['ocr_text']) && $row['ocr_text'] !== null ? (string) $row['ocr_text'] : null,
            isset($row['ai_markdown']) && $row['ai_markdown'] !== null ? (string) $row['ai_markdown'] : null,
            isset($row['ai_markdown_status']) && $row['ai_markdown_status'] !== null
                ? (string) $row['ai_markdown_status']
                : null,
            isset($row['ai_markdown_error']) && $row['ai_markdown_error'] !== null
                ? (string) $row['ai_markdown_error']
                : null,
            isset($row['pdf_path']) && $row['pdf_path'] !== null ? (string) $row['pdf_path'] : null
        );
    }
}
