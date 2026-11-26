<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A note written by the user inside a subject section. Notes are a sub-entity
 * of the section: the section save replaces the whole list atomically.
 */
final class SubjectSectionNote
{
    public const MAX_CONTENT_LENGTH = 20000;

    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_AI = 'ai';

    /** @var string */
    private $id;

    /** @var string */
    private $sectionId;

    /** @var string|null */
    private $title;

    /** @var string */
    private $content;

    /** @var string */
    private $source;

    private function __construct(
        string $id,
        string $sectionId,
        ?string $title,
        string $content,
        string $source
    ) {
        $this->id = $id;
        $this->sectionId = $sectionId;
        $this->title = $title;
        $this->content = $content;
        $this->source = $source;
    }

    public static function create(
        string $sectionId,
        ?string $title,
        string $content,
        ?string $source = null
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $sectionId,
            self::normalizeTitle($title),
            self::normalizeContent($content),
            self::normalizeSource($source)
        );
    }

    public static function fromPersistence(
        string $id,
        string $sectionId,
        ?string $title,
        string $content,
        ?string $source = null
    ): self {
        return new self(
            $id,
            $sectionId,
            self::normalizeTitle($title),
            self::normalizeContent($content),
            self::normalizeSource($source)
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function sectionId(): string
    {
        return $this->sectionId;
    }

    public function title(): ?string
    {
        return $this->title;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function source(): string
    {
        return $this->source;
    }

    public function isAiGenerated(): bool
    {
        return $this->source === self::SOURCE_AI;
    }

    public function belongsToSection(string $sectionId): bool
    {
        return $this->sectionId === $sectionId;
    }

    public function update(?string $title, string $content, ?string $source = null): void
    {
        $this->title = self::normalizeTitle($title);
        $this->content = self::normalizeContent($content);
        $this->source = self::normalizeSource($source ?? $this->source);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sectionId' => $this->sectionId,
            'title' => $this->title,
            'content' => $this->content,
            'source' => $this->source,
        ];
    }

    private static function normalizeTitle(?string $title): ?string
    {
        if ($title === null) {
            return null;
        }

        $title = trim($title);

        if ($title === '') {
            return null;
        }

        if (mb_strlen($title) > 190) {
            throw new InvalidArgumentException('Note title must be 190 characters or fewer.');
        }

        return $title;
    }

    private static function normalizeContent(string $content): string
    {
        $content = trim($content);

        if ($content === '') {
            throw new InvalidArgumentException('Note content is required.');
        }

        if (mb_strlen($content) > self::MAX_CONTENT_LENGTH) {
            throw new InvalidArgumentException(
                'Note content must be ' . self::MAX_CONTENT_LENGTH . ' characters or fewer.'
            );
        }

        return $content;
    }

    private static function normalizeSource(?string $source): string
    {
        if ($source === null || trim($source) === '') {
            return self::SOURCE_MANUAL;
        }

        $source = strtolower(trim($source));

        if (!in_array($source, [self::SOURCE_MANUAL, self::SOURCE_AI], true)) {
            throw new InvalidArgumentException('Note source must be manual or ai.');
        }

        return $source;
    }
}
