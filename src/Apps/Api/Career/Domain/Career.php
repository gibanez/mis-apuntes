<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use Ramsey\Uuid\Uuid;

final class Career
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /** @var string */
    private $id;

    /** @var string */
    private $userId;

    /** @var string */
    private $slug;

    /** @var string */
    private $name;

    /** @var string|null */
    private $description;

    /** @var int|null */
    private $durationSemesters;

    /** @var string */
    private $status;

    private function __construct(
        string $id,
        string $userId,
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status,
        ?string $slug = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->slug = $slug === null ? Slug::fromName($name) : Slug::fromName($slug);
        $this->name = $name;
        $this->description = $description;
        $this->durationSemesters = $durationSemesters;
        $this->status = $status;
    }

    public static function create(
        string $name,
        ?string $description = null,
        ?int $durationSemesters = null,
        string $status = self::STATUS_ACTIVE,
        ?string $slug = null,
        string $userId = 'user-1'
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $userId,
            $name,
            $description,
            $durationSemesters,
            $status,
            $slug
        );
    }

    public static function fromPersistence(
        string $id,
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status,
        ?string $slug = null,
        string $userId = 'user-1'
    ): self {
        return new self($id, $userId, $name, $description, $durationSemesters, $status, $slug);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function belongsToUser(string $userId): bool
    {
        return $this->userId === $userId;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function durationSemesters(): ?int
    {
        return $this->durationSemesters;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function updateDetails(
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->durationSemesters = $durationSemesters;
        $this->status = $status;
    }

    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
    }

    public function deactivate(): void
    {
        $this->status = self::STATUS_INACTIVE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'durationSemesters' => $this->durationSemesters,
            'status' => $this->status,
        ];
    }
}
