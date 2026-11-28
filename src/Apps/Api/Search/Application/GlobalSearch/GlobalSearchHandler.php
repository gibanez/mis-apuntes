<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Application\GlobalSearch;

use Gaby\Apps\Api\Search\Domain\SearchRepositoryInterface;
use Gaby\Apps\Api\Search\Domain\SearchResult;

final class GlobalSearchHandler
{
    /** @var SearchRepositoryInterface */
    private $search;

    public function __construct(SearchRepositoryInterface $search)
    {
        $this->search = $search;
    }

    /**
     * @return SearchResult[]
     */
    public function handle(GlobalSearchQuery $query): array
    {
        $term = trim($query->term);

        if (mb_strlen($term, 'UTF-8') < 2) {
            return [];
        }

        return $this->search->search($term, $query->limit, $query->sectionId, $query->userId);
    }
}
