<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Http;

use Gaby\Apps\Api\Ai\Application\Ask\AskCommand;
use Gaby\Apps\Api\Ai\Application\Ask\AskHandler;
use Gaby\Apps\Api\Ai\Domain\Exception\AiServiceException;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AiController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var AskHandler */
    private $askHandler;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(AskHandler $askHandler, OwnershipResolver $ownership)
    {
        $this->askHandler = $askHandler;
        $this->ownership = $ownership;
    }

    public function chat(Request $request, Response $response): Response
    {
        try {
            $body = $request->getParsedBody();
            $data = is_array($body) ? $body : [];

            $question = $this->requireString($data, 'question');
            $subjectId = $this->optionalString($data, 'subjectId');
            $sectionId = $this->optionalString($data, 'sectionId');
            $history = $this->readHistory($data);

            $userId = (string) $request->getAttribute('userId');

            if ($subjectId !== null) {
                $subjectId = $this->ownership->subject($userId, $subjectId)->id();
            }

            if ($sectionId !== null) {
                if ($subjectId === null) {
                    throw new InvalidArgumentException('A subject is required when a section is given.');
                }
                $sectionId = $this->ownership->section($userId, $subjectId, $sectionId)->id();
            }

            $reply = $this->askHandler->handle(new AskCommand($subjectId, $question, $sectionId, $history));

            return $this->json($response, ['reply' => $reply]);
        } catch (InvalidArgumentException $exception) {
            return $this->json($response, ['error' => $exception->getMessage()], 422);
        } catch (
            CareerNotFoundException | SubjectNotFoundException | SubjectSectionNotFoundException $exception
        ) {
            return $this->json($response, ['error' => $exception->getMessage()], 404);
        } catch (AiServiceException $exception) {
            return $this->json($response, ['error' => $exception->getMessage()], 502);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, array<string, string>>
     */
    private function readHistory(array $data): array
    {
        if (!array_key_exists('history', $data) || $data['history'] === null) {
            return [];
        }

        if (!is_array($data['history'])) {
            throw new InvalidArgumentException('History must be an array.');
        }

        $history = [];

        foreach ($data['history'] as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Every history message must be an object.');
            }

            $role = isset($item['role']) ? $item['role'] : null;
            $content = isset($item['content']) ? $item['content'] : null;

            if ($role !== 'user' && $role !== 'assistant') {
                throw new InvalidArgumentException('History role must be user or assistant.');
            }

            if (is_array($content) || is_object($content)) {
                throw new InvalidArgumentException('History content must be a string.');
            }

            $content = trim((string) $content);

            if ($content !== '') {
                $history[] = ['role' => $role, 'content' => $content];
            }
        }

        return $history;
    }
}
