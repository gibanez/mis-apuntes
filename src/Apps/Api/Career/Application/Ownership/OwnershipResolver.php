<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Application\Ownership;

use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectFileNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Apps\Api\Career\Domain\SubjectFile;
use Gaby\Apps\Api\Career\Domain\SubjectFileRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectSection;
use Gaby\Apps\Api\Career\Domain\SubjectSectionRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroup;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;

/**
 * Single place that turns ids/slugs from requests into entities the current
 * user is allowed to touch. Controllers get the user id from the JWT; nothing
 * in the payload can choose another owner.
 */
final class OwnershipResolver
{
    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectRepositoryInterface */
    private $subjects;

    /** @var SubjectSectionRepositoryInterface */
    private $sections;

    /** @var SubjectFileRepositoryInterface */
    private $files;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    public function __construct(
        CareerRepositoryInterface $careers,
        SubjectRepositoryInterface $subjects,
        SubjectSectionRepositoryInterface $sections,
        SubjectFileRepositoryInterface $files,
        SubjectYearGroupRepositoryInterface $groups
    ) {
        $this->careers = $careers;
        $this->subjects = $subjects;
        $this->sections = $sections;
        $this->files = $files;
        $this->groups = $groups;
    }

    public function career(string $userId, string $idOrSlug): Career
    {
        $career = $this->careers->findByIdOrSlugForUser($idOrSlug, $userId);

        if ($career === null) {
            throw CareerNotFoundException::withId($idOrSlug);
        }

        return $career;
    }

    public function subject(string $userId, string $idOrSlug): Subject
    {
        $subject = $this->subjects->findByIdOrSlug($idOrSlug);

        if ($subject === null) {
            throw SubjectNotFoundException::withId($idOrSlug);
        }

        // Report a foreign subject as a missing subject, not as a missing
        // career: controllers already translate SubjectNotFoundException to
        // 404 and the message must not reveal another user's career id.
        try {
            $this->career($userId, $subject->careerId());
        } catch (CareerNotFoundException $error) {
            throw SubjectNotFoundException::withId($idOrSlug);
        }

        return $subject;
    }

    public function section(string $userId, string $subjectIdOrSlug, string $sectionIdOrSlug): SubjectSection
    {
        $subject = $this->subject($userId, $subjectIdOrSlug);
        $section = $this->sections->findByIdOrSlug($sectionIdOrSlug);

        if ($section === null || !$section->belongsToSubject($subject->id())) {
            throw SubjectSectionNotFoundException::withIdForSubject($sectionIdOrSlug, $subject->id());
        }

        return $section;
    }

    public function sectionForUser(string $userId, string $idOrSlug): SubjectSection
    {
        $section = $this->sections->findByIdOrSlug($idOrSlug);

        if ($section === null) {
            throw SubjectSectionNotFoundException::withId($idOrSlug);
        }

        $this->subject($userId, $section->subjectId());

        return $section;
    }

    public function file(string $userId, string $subjectIdOrSlug, string $fileId): SubjectFile
    {
        $subject = $this->subject($userId, $subjectIdOrSlug);
        $file = $this->files->findById($fileId);

        if ($file === null || !$file->belongsToSubject($subject->id())) {
            throw SubjectFileNotFoundException::withId($fileId);
        }

        return $file;
    }

    public function group(string $userId, string $careerIdOrSlug, string $groupIdOrSlug): SubjectYearGroup
    {
        $career = $this->career($userId, $careerIdOrSlug);
        $group = $this->groups->findByIdOrSlug($groupIdOrSlug);

        if ($group === null || $group->careerId() !== $career->id()) {
            throw SubjectYearGroupNotFoundException::withIdForCareer($groupIdOrSlug, $career->id());
        }

        return $group;
    }

    public function groupForUser(string $userId, string $idOrSlug): SubjectYearGroup
    {
        $group = $this->groups->findByIdOrSlug($idOrSlug);

        if ($group === null) {
            throw SubjectYearGroupNotFoundException::withId($idOrSlug);
        }

        try {
            $this->career($userId, $group->careerId());
        } catch (CareerNotFoundException $error) {
            throw SubjectYearGroupNotFoundException::withId($idOrSlug);
        }

        return $group;
    }
}
