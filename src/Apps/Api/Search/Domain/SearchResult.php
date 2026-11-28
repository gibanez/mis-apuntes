<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Domain;

final class SearchResult
{
    /** @var string */
    private $type;

    /** @var string */
    private $id;

    /** @var string */
    private $title;

    /** @var string */
    private $snippet;

    /** @var int */
    private $score;

    /** @var string */
    private $careerSlug;

    /** @var string */
    private $subjectSlug;

    /** @var string */
    private $sectionSlug;

    public function __construct(
        string $type,
        string $id,
        string $title,
        string $snippet,
        int $score,
        string $careerSlug = '',
        string $subjectSlug = '',
        string $sectionSlug = ''
    ) {
        $this->type = $type;
        $this->id = $id;
        $this->title = $title;
        $this->snippet = $snippet;
        $this->score = $score;
        $this->careerSlug = $careerSlug;
        $this->subjectSlug = $subjectSlug;
        $this->sectionSlug = $sectionSlug;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function score(): int
    {
        return $this->score;
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
            'title' => $this->title,
            'snippet' => $this->snippet,
            'careerSlug' => $this->careerSlug,
            'subjectSlug' => $this->subjectSlug,
            'sectionSlug' => $this->sectionSlug,
        ];
    }
}
