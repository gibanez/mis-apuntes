<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\CreateCareer\CreateCareerCommand;
use Gaby\Apps\Api\Career\Application\CreateCareer\CreateCareerHandler;
use Gaby\Apps\Api\Career\Application\DeleteCareer\DeleteCareerCommand;
use Gaby\Apps\Api\Career\Application\DeleteCareer\DeleteCareerHandler;
use Gaby\Apps\Api\Career\Application\GetCareer\GetCareerHandler;
use Gaby\Apps\Api\Career\Application\GetCareer\GetCareerQuery;
use Gaby\Apps\Api\Career\Application\ListCareers\ListCareersHandler;
use Gaby\Apps\Api\Career\Application\ListCareers\ListCareersQuery;
use Gaby\Apps\Api\Career\Application\ListSubjects\ListSubjectsHandler;
use Gaby\Apps\Api\Career\Application\ListSubjects\ListSubjectsQuery;
use Gaby\Apps\Api\Career\Application\UpdateCareer\UpdateCareerCommand;
use Gaby\Apps\Api\Career\Application\UpdateCareer\UpdateCareerHandler;
use Gaby\Apps\Api\Career\Domain\Career;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Subject;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class CareerController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var CreateCareerHandler */
    private $createCareer;

    /** @var ListCareersHandler */
    private $listCareers;

    /** @var GetCareerHandler */
    private $getCareer;

    /** @var UpdateCareerHandler */
    private $updateCareer;

    /** @var DeleteCareerHandler */
    private $deleteCareer;

    /** @var ListSubjectsHandler */
    private $listSubjects;

    public function __construct(
        CreateCareerHandler $createCareer,
        ListCareersHandler $listCareers,
        GetCareerHandler $getCareer,
        UpdateCareerHandler $updateCareer,
        DeleteCareerHandler $deleteCareer,
        ListSubjectsHandler $listSubjects
    ) {
        $this->createCareer = $createCareer;
        $this->listCareers = $listCareers;
        $this->getCareer = $getCareer;
        $this->updateCareer = $updateCareer;
        $this->deleteCareer = $deleteCareer;
        $this->listSubjects = $listSubjects;
    }

    public function list(Request $request, Response $response): Response
    {
        $careers = $this->listCareers->handle(new ListCareersQuery());

        return $this->json($response, [
            'careers' => array_map(function (Career $career): array {
                return $career->toArray();
            }, $careers),
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (string) $args['id'];

        try {
            $career = $this->getCareer->handle(new GetCareerQuery($id));
            $subjects = $this->listSubjects->handle(new ListSubjectsQuery($id));
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        $payload = $career->toArray();
        $payload['subjects'] = array_map(function (Subject $subject): array {
            return $subject->toArray();
        }, $subjects);

        return $this->json($response, $payload);
    }

    public function create(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $command = new CreateCareerCommand(
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'durationSemesters', 1),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : '')
            );
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        }

        return $this->json($response, $this->createCareer->handle($command)->toArray(), 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $data = (array) $request->getParsedBody();

        try {
            $command = new UpdateCareerCommand(
                (string) $args['id'],
                $this->requireString($data, 'name'),
                $this->optionalString($data, 'description'),
                $this->optionalInt($data, 'durationSemesters', 1),
                $this->normalizeStatus(isset($data['status']) ? (string) $data['status'] : '')
            );
            $career = $this->updateCareer->handle($command);
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, $career->toArray());
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->deleteCareer->handle(new DeleteCareerCommand((string) $args['id']));
        } catch (CareerNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $response->withStatus(204);
    }

    private function normalizeStatus(string $status): string
    {
        return $status === Career::STATUS_INACTIVE ? Career::STATUS_INACTIVE : Career::STATUS_ACTIVE;
    }
}
