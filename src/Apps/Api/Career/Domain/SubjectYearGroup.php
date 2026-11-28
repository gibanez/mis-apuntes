<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * A named stage inside a career (e.g. "Año 1") that groups subjects. It cannot
 * live without its career, so it is a sub-entity of Career, not a module.
 */
final class SubjectYearGroup
{
    public const MAX_NAME_LENGTH = 120;

    /** @var string */
    private $id;

    /** @var string */
    private $careerId;

    /** @var string */
    private $slug;

    /** @var string */
    private $name;

    private function __construct(string $id, string $careerId, string $name, string $slug)
    {
        $this->id = $id;
        $this->careerId = $careerId;
        $this->name = $name;
        $this->slug = Slug::fromName($slug);
    }

    public static function create(string $careerId, string $name, string $slug): self
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Year group name is required.');
        }

        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new InvalidArgumentException('Year group name is too long.');
        }

        return new self(Uuid::uuid4()->toString(), $careerId, $name, $slug);
    }

    public static function fromPersistence(string $id, string $careerId, string $name, string $slug): self
    {
        return new self($id, $careerId, $name, $slug);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function careerId(): string
    {
        return $this->careerId;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Year group name is required.');
        }

        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new InvalidArgumentException('Year group name is too long.');
        }

        $this->name = $name;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'careerId' => $this->careerId,
            'slug' => $this->slug,
            'name' => $this->name,
        ];
    }
}
