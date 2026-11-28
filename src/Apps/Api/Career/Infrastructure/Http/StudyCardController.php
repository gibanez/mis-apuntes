<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes\GenerateStudyCardsFromNotesCommand;
use Gaby\Apps\Api\Career\Application\GenerateStudyCardsFromNotes\GenerateStudyCardsFromNotesHandler;
use Gaby\Apps\Api\Career\Application\ListStudyCards\ListStudyCardsHandler;
use Gaby\Apps\Api\Career\Application\ListStudyCards\ListStudyCardsQuery;
use Gaby\Apps\Api\Career\Application\ReviewStudyCard\ReviewStudyCardCommand;
use Gaby\Apps\Api\Career\Application\ReviewStudyCard\ReviewStudyCardHandler;
use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\StudyCardNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectNotFoundException;
use Gaby\Apps\Api\Career\Domain\StudyCard;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class StudyCardController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var GenerateStudyCardsFromNotesHandler */
    private $generate;

    /** @var ListStudyCardsHandler */
    private $list;

    /** @var ReviewStudyCardHandler */
    private $review;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(
        GenerateStudyCardsFromNotesHandler $generate,
        ListStudyCardsHandler $list,
        ReviewStudyCardHandler $review,
        OwnershipResolver $ownership
    ) {
        $this->generate = $generate;
        $this->list = $list;
        $this->review = $review;
        $this->ownership = $ownership;
    }

    public function list(Request $request, Response $response, array $args): Response
    {
        try {
            $cards = $this->list->handle(new ListStudyCardsQuery($this->resolveSubjectId($this->userId($request), (string) $args['subjectId'])));
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'cards' => array_map([$this, 'serializeCard'], $cards),
        ]);
    }

    public function generate(Request $request, Response $response, array $args): Response
    {
        try {
            $force = $this->optionalBool($this->body($request), 'force') ?? false;
            $cards = $this->generate->handle(
                new GenerateStudyCardsFromNotesCommand(
                    $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                    $force
                )
            );
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, [
            'generated' => count($cards),
            'cards' => array_map([$this, 'serializeCard'], $cards),
        ], 201);
    }

    public function review(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $this->body($request);
            $remembered = $this->requireString($data, 'result');

            if (!in_array($remembered, ['known', 'repeat'], true)) {
                throw new InvalidArgumentException('Result must be known or repeat.');
            }

            $card = $this->review->handle(new ReviewStudyCardCommand(
                $this->resolveSubjectId($this->userId($request), (string) $args['subjectId']),
                (string) $args['cardId'],
                $remembered === 'known'
            ));
        } catch (InvalidArgumentException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 422);
        } catch (SubjectNotFoundException | StudyCardNotFoundException $error) {
            return $this->json($response, ['error' => $error->getMessage()], 404);
        }

        return $this->json($response, ['card' => $this->serializeCard($card)]);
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
    private function serializeCard(StudyCard $card): array
    {
        return array_merge($card->toArray(), [
            'due' => $card->isDue(date('Y-m-d H:i:s')),
        ]);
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
