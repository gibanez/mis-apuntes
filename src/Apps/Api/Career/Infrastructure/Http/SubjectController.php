<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectCommand;
use Gaby\Apps\Api\Career\Application\CreateSubject\CreateSubjectHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubject\DeleteSubjectCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubject\DeleteSubjectHandler;
use Gaby\Apps\Api\Career\Application\GetSubject\GetSubjectHandler;
use Gaby\Apps\Api\Career\Application\GetSubject\GetSubjectQuery;
use Gaby\Apps\Api\Career\Application\ListSubjects\ListSubjectsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjects\ListSubjectsQuery;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectHandler;
use Gaby\Apps\Api\Career\Domain\CareerRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectYearGroupNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectYearGroupRepositoryInterface;
use Gaby\Apps\Api\Career\Domain\Email;
use Gaby\Apps\Api\Career\Domain\Phone;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SubjectController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateSubjectHandler */
    private $createSubject;

    /** @var ListSubjectsHandler */
    private $listSubjects;

    /** @var GetSubjectHandler */
    private $getSubject;

    /** @var UpdateSubjectHandler */
    private $updateSubject;

    /** @var DeleteSubjectHandler */
    private $deleteSubject;

    /** @var CareerRepositoryInterface */
    private $careers;

    /** @var SubjectYearGroupRepositoryInterface */
    private $groups;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        CreateSubjectHandler $createSubject,
        ListSubjectsHandler $listSubjects,
        GetSubjectHandler $getSubject,
        UpdateSubjectHandler $updateSubject,
        DeleteSubjectHandler $deleteSubject,
        CareerRepositoryInterface $careers,
        SubjectYearGroupRepositoryInterface $groups,
        OwnershipResolver $ownership
    ) {
        $this->createSubject = $createSubject;
        $this->listSubjects = $listSubjects;
        $this->getSubject = $getSubject;
        $this->updateSubject = $updateSubject;
        $this->deleteSubject = $deleteSubject;
        $this->careers = $careers;
        $this->groups = $groups;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $subjects = $this->listSubjects->handle(new ListSubjectsQuery($this->resolveCareerId($this->userId($request), (string) $args['careerId'])));
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'subjects' => array_map(function (Subject $subject): array {
                return $subject->toArray();
            }, $subjects),
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $subject = $this->getSubject->handle(new GetSubjectQuery(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId']),
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])
            ));
        } catch (CareerNotFoundException | SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $subject->toArray());
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $icon = $this->parseIcon($data)[0];
            $command = new CreateSubjectCommand(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId']),
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'semester', 1),
                $this->optionalInt($data, 'credits', 0),
                $this->optionalInt($data, 'workloadHours', 0),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : ''),
                $this->optionalString($data, 'teacherName'),
                $this->parseTeacherPhone($data),
                $this->parseSchedules($data),
                $this->normalizeKind(isset($data['kind']) ? (string) $data['kind'] : ''),
                $this->optionalString($data, 'color'),
                $this->resolveYearGroupId($this->userId($request), $this->optionalString($data, 'yearGroupId')),
                $this->parseTeacherEmail($data),
                $icon
            );
            $subject = $this->createSubject->handle($command);
        } catch (InvalidArgumentException | InvalidScheduleException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException | SubjectYearGroupNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $subject->toArray(), 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $icon = $this->parseIcon($data);
            $command = new UpdateSubjectCommand(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId']),
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'semester', 1),
                $this->optionalInt($data, 'credits', 0),
                $this->optionalInt($data, 'workloadHours', 0),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : ''),
                $this->optionalString($data, 'teacherName'),
                $this->parseTeacherPhone($data),
                $this->parseSchedules($data),
                $this->normalizeKind(isset($data['kind']) ? (string) $data['kind'] : ''),
                $this->optionalString($data, 'color'),
                $this->resolveYearGroupId($this->userId($request), $this->optionalString($data, 'yearGroupId')),
                $this->parseTeacherEmail($data),
                $icon[0],
                $icon[1]
            );
            $subject = $this->updateSubject->handle($command);
        } catch (InvalidArgumentException | InvalidScheduleException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException | SubjectNotFoundException | SubjectYearGroupNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $subject->toArray());
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->deleteSubject->handle(new DeleteSubjectCommand(
                $this->resolveCareerId($this->userId($request), (string) $args['careerId']),
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])
            ));
        } catch (CareerNotFoundException | SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }

    private function resolveCareerId(string $userId, string $idOrSlug): string
    {
        return $this->ownership->career($userId, $idOrSlug)->id();
    }

    private function resolveSubjectId(string $userId, string $idOrSlug): string
    {
        return $this->ownership->subject($userId, $idOrSlug)->id();
    }

    private function resolveYearGroupId(string $userId, ?string $idOrSlug): ?string
    {
        if ($idOrSlug === null || $idOrSlug === '') {
            return null;
        }

        $group = $this->groups->findByIdOrSlug($idOrSlug);

        if ($group === null || $this->careers->findByIdForUser($group->careerId(), $userId) === null) {
            throw SubjectYearGroupNotFoundException::withId($idOrSlug);
        }

        return $group->id();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function parseTeacherPhone(array $data): ?string
    {
        $phone = $this->optionalString($data, 'teacherPhone');

        return $phone === null ? null : Phone::fromInput($phone)->value();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function parseTeacherEmail(array $data): ?string
    {
        $email = $this->optionalString($data, 'teacherEmail');

        return $email === null ? null : Email::fromInput($email)->value();
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, array<string, mixed>>
     */
    private function parseSchedules(array $data): array
    {
        if (!array_key_exists('schedules', $data) || $data['schedules'] === null) {
            return [];
        }

        if (!is_array($data['schedules'])) {
            throw new InvalidArgumentException('Schedules must be a list.');
        }

        $rows = [];

        foreach ($data['schedules'] as $schedule) {
            if (!is_array($schedule)) {
                throw new InvalidScheduleException('Each schedule must be an object.');
            }

            $weekday = $this->normalizeWeekday(isset($schedule['weekday']) ? (string) $schedule['weekday'] : '');
            $startTime = isset($schedule['startTime']) ? trim((string) $schedule['startTime']) : '';
            $endTime = isset($schedule['endTime']) ? trim((string) $schedule['endTime']) : '';

            $rows[] = [
                'weekday' => $weekday,
                'startTime' => $startTime,
                'endTime' => $endTime,
            ];
        }

        return $rows;
    }

    private function normalizeWeekday(string $weekday): string
    {
        return strtolower(trim($weekday));
    }

    private function normalizeStatus(string $status): string
    {
        return $status === Subject::STATUS_INACTIVE ? Subject::STATUS_INACTIVE : Subject::STATUS_ACTIVE;
    }

    private function normalizeKind(string $kind): string
    {
        return $kind === Subject::KIND_PROMOTIONAL ? Subject::KIND_PROMOTIONAL : Subject::KIND_REGULAR;
    }

    /**
     * An explicit empty icon clears the value on update; an absent key leaves it alone.
     *
     * @param array<string, mixed> $data
     * @return array{0: string|null, 1: bool}
     */
    private function parseIcon(array $data): array
    {
        if (!array_key_exists('icon', $data) || $data['icon'] === null) {
            return [null, false];
        }

        $icon = Subject::normalizeIcon((string) $data['icon']);

        return [$icon, $icon === null];
    }
}
