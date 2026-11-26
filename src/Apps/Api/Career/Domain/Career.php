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
    private $name;

    /** @var string|null */
    private $description;

    /** @var int|null */
    private $durationSemesters;

    /** @var string */
    private $status;

    private function __construct(
        string $id,
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->durationSemesters = $durationSemesters;
        $this->status = $status;
    }

    public static function create(
        string $name,
        ?string $description = null,
        ?int $durationSemesters = null,
        string $status = self::STATUS_ACTIVE
    ): self {
        return new self(
            Uuid::uuid4()->toString(),
            $name,
            $description,
            $durationSemesters,
            $status
        );
    }

    public static function fromPersistence(
        string $id,
        string $name,
        ?string $description,
        ?int $durationSemesters,
        string $status
    ): self {
        return new self($id, $name, $description, $durationSemesters, $status);
    }

    public function id(): string
    {
        return $this->id;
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
            'name' => $this->name,
            'description' => $this->description,
            'durationSemesters' => $this->durationSemesters,
            'status' => $this->status,
        ];
    }
}
