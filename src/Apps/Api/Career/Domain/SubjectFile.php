<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A file attached to a subject. The entity owns the UUID; the storage only
 * decides the final filename on disk. The AI Markdown fields are filled by a
 * background task and are part of the file so the chat context can read them.
 */
final class SubjectFile
{
    public const MAX_SIZE_BYTES = 10485760; // 10 MB

    /**
     * Class recordings are long, so audio gets its own limit. The value is
     * mirrored by `upload_max_filesize`/`post_max_size` and nginx.
     */
    public const MAX_AUDIO_SIZE_BYTES = 104857600; // 100 MB

    public const MIME_DOC = 'application/msword';
    public const MIME_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public const MARKDOWN_STATUS_PENDING = 'pending';
    public const MARKDOWN_STATUS_PROCESSING = 'processing';
    public const MARKDOWN_STATUS_DONE = 'done';
    public const MARKDOWN_STATUS_FAILED = 'failed';

    /** @var array<string, string> */
    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt',
        'text/markdown' => 'md',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/zip' => 'zip',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/m4a' => 'm4a',
        'audio/x-m4a' => 'm4a',
    ];

    /** @var string */
    private $id;

    /** @var string */
    private $subjectId;

    /** @var string */
    private $originalName;

    /** @var string */
    private $path;

    /** @var string */
    private $mimeType;

    /** @var int */
    private $sizeBytes;

    /** @var string|null */
    private $ocrText;

    /** @var string|null */
    private $aiMarkdown;

    /** @var string|null */
    private $aiMarkdownStatus;

    /** @var string|null */
    private $aiMarkdownError;

    /** @var string|null */
    private $pdfPath;

    private function __construct(
        string $id,
        string $subjectId,
        string $originalName,
        string $path,
        string $mimeType,
        int $sizeBytes,
        ?string $ocrText = null,
        ?string $aiMarkdown = null,
        ?string $aiMarkdownStatus = null,
        ?string $aiMarkdownError = null,
        ?string $pdfPath = null
    ) {
        $this->id = $id;
        $this->subjectId = $subjectId;
        $this->originalName = $originalName;
        $this->path = $path;
        $this->mimeType = $mimeType;
        $this->sizeBytes = $sizeBytes;
        $this->ocrText = $ocrText;
        $this->aiMarkdown = $aiMarkdown;
        $this->aiMarkdownStatus = $aiMarkdownStatus;
        $this->aiMarkdownError = $aiMarkdownError;
        $this->pdfPath = $pdfPath;
    }

    public static function create(
        string $subjectId,
        string $originalName,
        string $path,
        string $mimeType,
        int $sizeBytes,
        ?string $ocrText = null,
        ?string $aiMarkdownStatus = self::MARKDOWN_STATUS_PENDING
    ): self {
        $mime = self::normalizeMime($mimeType, $originalName);

        if (self::extensionForMime($mime) === '') {
            throw new InvalidArgumentException('Unsupported file type.');
        }

        if ($sizeBytes <= 0 || $sizeBytes > self::maxSizeForMime($mime)) {
            throw new InvalidArgumentException(self::sizeErrorMessage($mime));
        }

        return new self(
            Uuid::uuid4()->toString(),
            $subjectId,
            basename($originalName),
            $path,
            $mime,
            $sizeBytes,
            $ocrText,
            null,
            $aiMarkdownStatus
        );
    }

    public static function fromPersistence(
        string $id,
        string $subjectId,
        string $originalName,
        string $path,
        string $mimeType,
        int $sizeBytes,
        ?string $ocrText = null,
        ?string $aiMarkdown = null,
        ?string $aiMarkdownStatus = null,
        ?string $aiMarkdownError = null,
        ?string $pdfPath = null
    ): self {
        return new self(
            $id,
            $subjectId,
            $originalName,
            $path,
            $mimeType,
            $sizeBytes,
            $ocrText,
            $aiMarkdown,
            $aiMarkdownStatus,
            $aiMarkdownError,
            $pdfPath
        );
    }

    public static function extensionForMime(string $mimeType): string
    {
        $mime = strtolower(trim($mimeType));

        return isset(self::MIME_EXTENSIONS[$mime]) ? self::MIME_EXTENSIONS[$mime] : '';
    }

    /**
     * M4A is an MP4 container, so fileinfo/libmagic report `video/mp4` (and
     * some clients send `application/octet-stream`). The extension is the only
     * reliable hint: normalize it to the canonical audio MIME so the file is
     * whitelisted, plays in the audio tab and keeps the larger size limit.
     */
    public static function normalizeMime(string $mimeType, string $originalName = ''): string
    {
        $mime = strtolower(trim($mimeType));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($extension === 'm4a') {
            return 'audio/mp4';
        }

        if ($extension === 'mp3' && ($mime === '' || $mime === 'audio/mp3' || $mime === 'video/mp3')) {
            return 'audio/mpeg';
        }

        return $mime;
    }

    public static function maxSizeForMime(string $mimeType): int
    {
        return self::isAudioMime($mimeType) ? self::MAX_AUDIO_SIZE_BYTES : self::MAX_SIZE_BYTES;
    }

    public static function sizeErrorMessage(string $mimeType): string
    {
        return sprintf(
            'File size must be between 1 byte and %d MB.',
            (int) (self::maxSizeForMime($mimeType) / (1024 * 1024))
        );
    }

    public static function isImageMime(string $mimeType): bool
    {
        return strpos(strtolower(trim($mimeType)), 'image/') === 0
            && self::extensionForMime($mimeType) !== '';
    }

    public static function isAudioMime(string $mimeType): bool
    {
        return strpos(strtolower(trim($mimeType)), 'audio/') === 0
            && self::extensionForMime($mimeType) !== '';
    }

    /** Legacy .doc and OOXML .docx share the conversion and extraction rules. */
    public static function isWordMime(string $mimeType): bool
    {
        $mime = strtolower(trim($mimeType));

        return $mime === self::MIME_DOC || $mime === self::MIME_DOCX;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function originalName(): string
    {
        return $this->originalName;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function mimeType(): string
    {
        return $this->mimeType;
    }

    public function sizeBytes(): int
    {
        return $this->sizeBytes;
    }

    public function ocrText(): ?string
    {
        return $this->ocrText;
    }

    public function aiMarkdown(): ?string
    {
        return $this->aiMarkdown;
    }

    public function aiMarkdownStatus(): ?string
    {
        return $this->aiMarkdownStatus;
    }

    public function aiMarkdownError(): ?string
    {
        return $this->aiMarkdownError;
    }

    public function pdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function pdfUrl(): ?string
    {
        if ($this->pdfPath === null) {
            return null;
        }

        return '/api/subjects/' . $this->subjectId . '/files/' . $this->id . '/pdf';
    }

    public function withOcrText(string $text): self
    {
        $copy = clone $this;
        $copy->ocrText = $text;

        return $copy;
    }

    public function withPdfPath(string $path): self
    {
        $copy = clone $this;
        $copy->pdfPath = $path;

        return $copy;
    }

    public function withAiMarkdownState(?string $markdown, string $status, ?string $error = null): self
    {
        $copy = clone $this;
        $copy->aiMarkdown = $markdown;
        $copy->aiMarkdownStatus = $status;
        $copy->aiMarkdownError = $error;

        return $copy;
    }

    public function belongsToSubject(string $subjectId): bool
    {
        return $this->subjectId === $subjectId;
    }

    public function isImage(): bool
    {
        return strpos(strtolower($this->mimeType), 'image/') === 0;
    }

    public function isAudio(): bool
    {
        return self::isAudioMime($this->mimeType);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'subjectId' => $this->subjectId,
            'originalName' => $this->originalName,
            'url' => '/api/subjects/' . $this->subjectId . '/files/' . $this->id . '/download',
            'mimeType' => $this->mimeType,
            'sizeBytes' => $this->sizeBytes,
            'isAudio' => $this->isAudio(),
            'pdfUrl' => $this->pdfUrl(),
            'ocrText' => $this->ocrText,
            'aiMarkdown' => $this->aiMarkdown,
            'aiMarkdownStatus' => $this->aiMarkdownStatus,
            'aiMarkdownError' => $this->aiMarkdownError,
        ];
    }
}
