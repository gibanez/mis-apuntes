<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Domain;

interface SearchRepositoryInterface
{
    /**
     * When a section id is given, only its notes and linked files are searched.
     * The user id always restricts results to that user's careers.
     *
     * @return SearchResult[]
     */
    public function search(string $term, int $limit, ?string $sectionId = null, ?string $userId = null): array;
}
