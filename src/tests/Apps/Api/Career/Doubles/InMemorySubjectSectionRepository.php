<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Career\Doubles;

use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionNote;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;

final class InMemorySubjectSectionRepository implements SubjectSectionRepositoryInterface
{
    /** @var array<string, SubjectSection> */
    private $sections = [];

    public function findById(string $id): ?SubjectSection
    {
        return isset($this->sections[$id]) ? $this->cloneSection($this->sections[$id]) : null;
    }

    public function findByIdOrSlug(string $idOrSlug): ?SubjectSection
    {
        $found = $this->findById($idOrSlug);
        if ($found !== null) {
            return $found;
        }

        foreach ($this->sections as $section) {
            if ($section->slug() === $idOrSlug) {
                return $this->cloneSection($section);
            }
        }

        return null;
    }

    public function existsBySlug(string $slug, ?string $excludeId = null): bool
    {
        foreach ($this->sections as $section) {
            if ($section->slug() === $slug && $section->id() !== $excludeId) {
                return true;
            }
        }

        return false;
    }

    public function existsBySlugForSubject(string $slug, string $subjectId, ?string $excludeId = null): bool
    {
        foreach ($this->sections as $section) {
            if ($section->slug() === $slug
                && $section->belongsToSubject($subjectId)
                && $section->id() !== $excludeId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return SubjectSection[]
     */
    public function findAllBySubject(string $subjectId): array
    {
        $result = [];

        foreach ($this->sections as $section) {
            if ($section->belongsToSubject($subjectId)) {
                $result[] = $this->cloneSection($section);
            }
        }

        return $result;
    }

    public function save(SubjectSection $section): void
    {
        $this->sections[$section->id()] = $this->cloneSection($section);
    }

    public function linkFile(string $sectionId, string $fileId): void
    {
        if (!isset($this->sections[$sectionId])) {
            return;
        }

        $section = $this->sections[$sectionId];
        $section->linkFile($fileId);
        $this->sections[$sectionId] = $this->cloneSection($section);
    }

    public function delete(string $id): void
    {
        unset($this->sections[$id]);
    }

    private function cloneSection(SubjectSection $section): SubjectSection
    {
        return SubjectSection::fromPersistence(
            $section->id(),
            $section->subjectId(),
            $section->title(),
            $section->fileIds(),
            array_map(function (SubjectSectionNote $note): array {
                return $note->toArray();
            }, $section->notes()),
            $section->slug()
        );
    }
}
