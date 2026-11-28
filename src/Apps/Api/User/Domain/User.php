<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\User\Domain;

use Ramsey\Uuid\Uuid;

final class User
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const PROVIDER_LOCAL = 'local';
    public const PROVIDER_GOOGLE = 'google';

    /** @var string */
    private $id;

    /** @var string */
    private $name;

    /** @var string */
    private $email;

    /** @var string|null Null for users that only authenticate with Google. */
    private $passwordHash;

    /** @var string */
    private $status;

    /** @var string */
    private $provider;

    /** @var string|null */
    private $googleId;

    /** @var string|null Preferred year group id; null means no menu filter. */
    private $defaultYearGroupId;

    private function __construct(
        string $id,
        string $name,
        string $email,
        ?string $passwordHash,
        string $status,
        string $provider,
        ?string $googleId,
        ?string $defaultYearGroupId = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->status = $status;
        $this->provider = $provider;
        $this->googleId = $googleId;
        $this->defaultYearGroupId = $defaultYearGroupId;
    }

    public static function create(string $name, string $email, string $password): self
    {
        return new self(
            Uuid::uuid4()->toString(),
            $name,
            $email,
            (string) password_hash($password, PASSWORD_BCRYPT),
            self::STATUS_ACTIVE,
            self::PROVIDER_LOCAL,
            null
        );
    }

    public static function fromPersistence(
        string $id,
        string $name,
        string $email,
        ?string $passwordHash,
        string $status,
        string $provider,
        ?string $googleId,
        ?string $defaultYearGroupId = null
    ): self {
        return new self(
            $id,
            $name,
            $email,
            $passwordHash,
            $status,
            $provider,
            $googleId,
            $defaultYearGroupId
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function googleId(): ?string
    {
        return $this->googleId;
    }

    public function defaultYearGroupId(): ?string
    {
        return $this->defaultYearGroupId;
    }

    public function setDefaultYearGroup(?string $groupId): void
    {
        $this->defaultYearGroupId = $groupId;
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'provider' => $this->provider,
            'defaultYearGroupId' => $this->defaultYearGroupId,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function changePassword(string $password): void
    {
        $this->passwordHash = (string) password_hash($password, PASSWORD_BCRYPT);
    }

    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
    }

    public function deactivate(): void
    {
        $this->status = self::STATUS_INACTIVE;
    }
}
