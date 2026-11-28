<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A grade obtained in a subject: free-form result, date, optional description
 * and a set of images already uploaded to the subject (e.g. a photo of the
 * exam). Images stay in subject_files; the grade only links them.
 */
final class SubjectGrade
{
    /** @var string */
    private $id;

    /** @var string */
    private $subjectId;

    /** @var string */
    private $grade;

    /** @var string 'Y-m-d' */
    private $gradedAt;

    /** @var string|null */
    private $description;

    /** @var string[] */
    private $fileIds;

    /**
     * @param string[] $fileIds
     */
    private function __construct(
        string $id,
        string $subjectId,
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds
    ) {
        $this->id = $id;
        $this->subjectId = $subjectId;
        $this->grade = $this->normalizeGrade($grade);
        $this->gradedAt = $this->normalizeGradedAt($gradedAt);
        $this->description = $this->normalizeDescription($description);
        $this->fileIds = array_values(array_unique(array_map('strval', $fileIds)));
    }

    /**
     * @param string[] $fileIds
     */
    public static function create(
        string $subjectId,
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds = []
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $subjectId,
            $grade,
            $gradedAt,
            $description,
            $fileIds
        );
    }

    /**
     * @param string[] $fileIds
     */
    public static function fromPersistence(
        string $id,
        string $subjectId,
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds = []
    ): self {
        return new self($id, $subjectId, $grade, $gradedAt, $description, $fileIds);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function grade(): string
    {
        return $this->grade;
    }

    public function gradedAt(): string
    {
        return $this->gradedAt;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    /**
     * @return string[]
     */
    public function fileIds(): array
    {
        return $this->fileIds;
    }

    public function belongsToSubject(string $subjectId): bool
    {
        return $this->subjectId === $subjectId;
    }

    /**
     * @param string[] $fileIds
     */
    public function updateDetails(
        string $grade,
        string $gradedAt,
        ?string $description,
        array $fileIds
    ): void {
        $this->grade = $this->normalizeGrade($grade);
        $this->gradedAt = $this->normalizeGradedAt($gradedAt);
        $this->description = $this->normalizeDescription($description);
        $this->fileIds = array_values(array_unique(array_map('strval', $fileIds)));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'subjectId' => $this->subjectId,
            'grade' => $this->grade,
            'gradedAt' => $this->gradedAt,
            'description' => $this->description,
            'fileIds' => $this->fileIds,
        ];
    }

    private function normalizeGrade(string $grade): string
    {
        $grade = trim($grade);

        if ($grade === '') {
            throw new InvalidArgumentException('Grade is required.');
        }

        if (mb_strlen($grade) > 32) {
            throw new InvalidArgumentException('Grade must be 32 characters or fewer.');
        }

        return $grade;
    }

    private function normalizeGradedAt(string $gradedAt): string
    {
        $gradedAt = trim($gradedAt);

        if (
            preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $gradedAt, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new InvalidArgumentException('Grade date must be a valid date in YYYY-MM-DD format.');
        }

        return $gradedAt;
    }

    private function normalizeDescription(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        $description = trim($description);

        return $description === '' ? null : $description;
    }
}
