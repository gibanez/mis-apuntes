<?php

declare(strict_types=1);

namespace Gaby\Tests\Apps\Api\Search\Doubles;

use Gaby\Apps\Api\Search\Domain\SearchRepositoryInterface;
use Gaby\Apps\Api\Search\Domain\SearchResult;

final class InMemorySearchRepository implements SearchRepositoryInterface
{
    /** @var SearchResult[] */
    private $results;

    /** @var string */
    public $lastTerm = '';

    /** @var int */
    public $lastLimit = 0;

    /** @var string|null */
    public $lastSectionId = null;

    /** @var string|null */
    public $lastUserId = null;

    /**
     * @param SearchResult[] $results
     */
    public function __construct(array $results = [])
    {
        $this->results = $results;
    }

    /**
     * @return SearchResult[]
     */
    public function search(string $term, int $limit, ?string $sectionId = null, ?string $userId = null): array
    {
        $this->lastTerm = $term;
        $this->lastLimit = $limit;
        $this->lastSectionId = $sectionId;
        $this->lastUserId = $userId;

        return array_slice($this->results, 0, $limit);
    }
}
