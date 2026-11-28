<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Application\GlobalSearch;

final class GlobalSearchQuery
{
    /** @var string */
    public $term;

    /** @var int */
    public $limit;

    /** @var string|null */
    public $sectionId;

    /** @var string|null */
    public $userId;

    public function __construct(
        string $term,
        int $limit = 30,
        ?string $sectionId = null,
        ?string $userId = null
    ) {
        $this->term = $term;
        $this->limit = $limit;
        $this->sectionId = $sectionId;
        $this->userId = $userId;
    }
}
