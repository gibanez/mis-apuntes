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
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubject\UpdateSubjectHandler;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\InvalidScheduleException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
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

    public function __construct(
        CreateSubjectHandler $createSubject,
        ListSubjectsHandler $listSubjects,
        GetSubjectHandler $getSubject,
        UpdateSubjectHandler $updateSubject,
        DeleteSubjectHandler $deleteSubject
    ) {
        $this->createSubject = $createSubject;
        $this->listSubjects = $listSubjects;
        $this->getSubject = $getSubject;
        $this->updateSubject = $updateSubject;
        $this->deleteSubject = $deleteSubject;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $subjects = $this->listSubjects->handle(new ListSubjectsQuery((string) $args['careerId']));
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
                (string) $args['careerId'],
                (string) $args['subjectId']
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
            $command = new CreateSubjectCommand(
                (string) $args['careerId'],
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'semester', 1),
                $this->optionalInt($data, 'credits', 0),
                $this->optionalInt($data, 'workloadHours', 0),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : ''),
                $this->optionalString($data, 'teacherName'),
                $this->parseTeacherPhone($data),
                $this->parseSchedules($data),
                $this->normalizeKind(isset($data['kind']) ? (string) $data['kind'] : '')
            );
            $subject = $this->createSubject->handle($command);
        } catch (InvalidArgumentException | InvalidScheduleException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $subject->toArray(), 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $command = new UpdateSubjectCommand(
                (string) $args['careerId'],
                (string) $args['subjectId'],
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'semester', 1),
                $this->optionalInt($data, 'credits', 0),
                $this->optionalInt($data, 'workloadHours', 0),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : ''),
                $this->optionalString($data, 'teacherName'),
                $this->parseTeacherPhone($data),
                $this->parseSchedules($data),
                $this->normalizeKind(isset($data['kind']) ? (string) $data['kind'] : '')
            );
            $subject = $this->updateSubject->handle($command);
        } catch (InvalidArgumentException | InvalidScheduleException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException | SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $subject->toArray());
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->deleteSubject->handle(new DeleteSubjectCommand(
                (string) $args['careerId'],
                (string) $args['subjectId']
            ));
        } catch (CareerNotFoundException | SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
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
}
