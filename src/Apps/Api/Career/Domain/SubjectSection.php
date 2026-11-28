<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A titled group inside a subject (for example "Parcial 1"). It owns notes and
 * a list of file ids; files are not moved, they can be linked from many sections.
 */
final class SubjectSection
{
    /** @var string */
    private $id;

    /** @var string */
    private $slug;

    /** @var string */
    private $subjectId;

    /** @var string */
    private $title;

    /** @var SubjectSectionNote[] */
    private $notes;

    /** @var string[] */
    private $fileIds;

    /**
     * @param SubjectSectionNote[] $notes
     * @param string[] $fileIds
     */
    private function __construct(
        string $id,
        string $subjectId,
        string $title,
        array $notes,
        array $fileIds,
        ?string $slug = null
    ) {
        $this->id = $id;
        $this->slug = $slug === null ? Slug::fromName($title) : Slug::fromName($slug);
        $this->subjectId = $subjectId;
        $this->title = $title;
        $this->notes = $notes;
        $this->fileIds = $fileIds;
    }

    /**
     * @param string[] $fileIds
     * @param array<int, array<string, mixed>> $noteRows
     */
    public static function create(
        string $subjectId,
        string $title,
        array $fileIds = [],
        array $noteRows = [],
        ?string $slug = null
    ): self {
        $id = Uuid::uuid4()->toString();
        $normalizedTitle = self::normalizeTitle($title);

        return new self(
            $id,
            $subjectId,
            $normalizedTitle,
            self::buildNotes($id, $noteRows, false),
            self::normalizeFileIds($fileIds),
            $slug === null ? Slug::fromName($normalizedTitle) : $slug
        );
    }

    /**
     * @param string[] $fileIds
     * @param array<int, array<string, mixed>> $noteRows
     */
    public static function fromPersistence(
        string $id,
        string $subjectId,
        string $title,
        array $fileIds = [],
        array $noteRows = [],
        ?string $slug = null
    ): self {
        return new self(
            $id,
            $subjectId,
            self::normalizeTitle($title),
            self::buildNotes($id, $noteRows, true),
            self::normalizeFileIds($fileIds),
            $slug
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return SubjectSectionNote[]
     */
    public function notes(): array
    {
        return $this->notes;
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

    public function linkFile(string $fileId): void
    {
        $fileId = trim($fileId);

        if ($fileId === '') {
            throw new InvalidArgumentException('File id must be a non-empty string.');
        }

        if (!in_array($fileId, $this->fileIds, true)) {
            $this->fileIds[] = $fileId;
        }
    }

    /**
     * @param string[] $fileIds
     * @param array<int, array<string, mixed>> $noteRows
     */
    public function updateDetails(string $title, array $fileIds, array $noteRows): void
    {
        $this->title = self::normalizeTitle($title);
        $this->notes = self::buildNotes($this->id, $noteRows, false);
        $this->fileIds = self::normalizeFileIds($fileIds);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'subjectId' => $this->subjectId,
            'title' => $this->title,
            'fileIds' => $this->fileIds,
            'notes' => array_map(function (SubjectSectionNote $note): array {
                return $note->toArray();
            }, $this->notes),
        ];
    }

    private static function normalizeTitle(string $title): string
    {
        $title = trim($title);

        if ($title === '') {
            throw new InvalidArgumentException('Section title is required.');
        }

        if (mb_strlen($title) > 190) {
            throw new InvalidArgumentException('Section title must be 190 characters or fewer.');
        }

        return $title;
    }

    /**
     * @param string[] $fileIds
     * @return string[]
     */
    private static function normalizeFileIds(array $fileIds): array
    {
        $ids = [];

        foreach ($fileIds as $fileId) {
            if (!is_string($fileId) || trim($fileId) === '') {
                throw new InvalidArgumentException('File ids must be non-empty strings.');
            }

            $ids[] = trim($fileId);
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return SubjectSectionNote[]
     */
    private static function buildNotes(string $sectionId, array $rows, bool $fromPersistence): array
    {
        $notes = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Each note must be an object.');
            }

            $title = isset($row['title']) && $row['title'] !== null ? (string) $row['title'] : null;
            $content = isset($row['content']) ? (string) $row['content'] : '';
            $source = isset($row['source']) ? (string) $row['source'] : null;

            if ($title === null && $content === '') {
                continue;
            }

            if ($content === '') {
                throw new InvalidArgumentException('Note content is required.');
            }

            $notes[] = $fromPersistence
                ? SubjectSectionNote::fromPersistence(
                    isset($row['id']) ? (string) $row['id'] : '',
                    $sectionId,
                    $title,
                    $content,
                    $source
                )
                : SubjectSectionNote::create($sectionId, $title, $content, $source);
        }

        return $notes;
    }
}
