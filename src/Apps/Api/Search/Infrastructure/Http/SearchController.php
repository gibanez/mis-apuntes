<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Infrastructure\Http;

use Gaby\Apps\Api\Career\Application\Ownership\OwnershipResolver;
use Gaby\Apps\Api\Career\Domain\Exception\CareerNotFoundException;
use Gaby\Apps\Api\Career\Domain\Exception\SubjectSectionNotFoundException;
use Gaby\Apps\Api\Search\Application\GlobalSearch\GlobalSearchHandler;
use Gaby\Apps\Api\Search\Application\GlobalSearch\GlobalSearchQuery;
use Gaby\Apps\Api\Search\Domain\SearchResult;
use Gaby\Shared\Http\JsonResponseTrait;
use Gaby\Shared\Http\RequestInputTrait;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchController
{
    use JsonResponseTrait;
    use RequestInputTrait;

    /** @var GlobalSearchHandler */
    private $search;

    /** @var OwnershipResolver */
    private $ownership;

    public function __construct(GlobalSearchHandler $search, OwnershipResolver $ownership)
    {
        $this->search = $search;
        $this->ownership = $ownership;
    }

    public function search(Request $request, Response $response): Response
    {
        try {
            $term = $this->requireString((array) $request->getQueryParams(), 'q');
        } catch (InvalidArgumentException $exception) {
            return $this->json($response, ['error' => $exception->getMessage()], 422);
        }

        if (mb_strlen($term, 'UTF-8') < 2) {
            return $this->json($response, ['error' => 'Search term must have at least 2 characters.'], 422);
        }

        $params = (array) $request->getQueryParams();

        try {
            $sectionId = $this->optionalString($params, 'sectionId');
        } catch (InvalidArgumentException $exception) {
            return $this->json($response, ['error' => $exception->getMessage()], 422);
        }

        try {
            $userId = (string) $request->getAttribute('userId');

            if ($sectionId !== null) {
                $sectionId = $this->ownership->sectionForUser($userId, $sectionId)->id();
            }
        } catch (CareerNotFoundException | SubjectSectionNotFoundException $exception) {
            return $this->json($response, ['error' => $exception->getMessage()], 404);
        }

        $results = $this->search->handle(new GlobalSearchQuery($term, 30, $sectionId, $userId));

        return $this->json($response, [
            'results' => array_map(function (SearchResult $result): array {
                return $result->toArray();
            }, $results),
        ]);
    }
}
