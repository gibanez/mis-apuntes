<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Domain;

/**
 * Turns extracted plain text into Markdown. Implementations must preserve the
 * whole content: no summaries, no omissions and no invented data.
 */
interface MarkdownConverterInterface
{
    public function convert(string $text, string $filename): string;
}
