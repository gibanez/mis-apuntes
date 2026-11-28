<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateSubjectReminder\CreateSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\CreateSubjectReminder\CreateSubjectReminderHandler;
use Gaby\Apps\Api\Career\Application\DeleteSubjectReminder\DeleteSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\DeleteSubjectReminder\DeleteSubjectReminderHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectReminders\ListSubjectRemindersHandler;
use Gaby\Apps\Api\Career\Application\ListSubjectReminders\ListSubjectRemindersQuery;
use Gaby\Apps\Api\Career\Application\UpdateSubjectReminder\UpdateSubjectReminderCommand;
use Gaby\Apps\Api\Career\Application\UpdateSubjectReminder\UpdateSubjectReminderHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectReminderNotFoundException;
use Gaby\Apps\Api\Career\Domain\SubjectReminder;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SubjectReminderController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateSubjectReminderHandler */
    private $create;

    /** @var ListSubjectRemindersHandler */
    private $list;

    /** @var UpdateSubjectReminderHandler */
    private $update;

    /** @var DeleteSubjectReminderHandler */
    private $delete;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        CreateSubjectReminderHandler $create,
        ListSubjectRemindersHandler $list,
        UpdateSubjectReminderHandler $update,
        DeleteSubjectReminderHandler $delete,
        OwnershipResolver $ownership
    ) {
        $this->create = $create;
        $this->list = $list;
        $this->update = $update;
        $this->delete = $delete;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $reminders = $this->list->handle(new ListSubjectRemindersQuery($this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'reminders' => array_map(function (SubjectReminder $reminder): array {
                return $reminder->toArray();
            }, $reminders),
        ]);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $reminder = $this->create->handle(new CreateSubjectReminderCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                $this->requireString($data, 'type'),
                $this->requireString($data, 'title'),
                $this->optionalString($data, 'description'),
                $this->requireString($data, 'dueDate'),
                $this->optionalString($data, 'dueTime'),
                $this->optionalString($data, 'grade')
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['reminder' => $reminder->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $reminder = $this->update->handle(new UpdateSubjectReminderCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['reminderId'],
                $this->requireString($data, 'type'),
                $this->requireString($data, 'title'),
                $this->optionalString($data, 'description'),
                $this->requireString($data, 'dueDate'),
                $this->optionalString($data, 'dueTime'),
                $this->optionalString($data, 'grade')
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | SubjectReminderNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['reminder' => $reminder->toArray()]);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->delete->handle(new DeleteSubjectReminderCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['reminderId']
            ));
        } catch (SubjectNotFoundException | SubjectReminderNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
    }

    private function userId(Request $request): string
    {
        return (string) $request->getAttribute('userId');
    }

    private function resolveSubjectId(string $userId, string $idOrSlug): string
    {
        return $this->ownership->subject($userId, $idOrSlug)->id();
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
    }
}
