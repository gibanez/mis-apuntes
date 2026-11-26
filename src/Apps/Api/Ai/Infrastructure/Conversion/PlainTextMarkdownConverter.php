<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Ai\Infrastructure\Conversion;

use Gaby\Apps\Api\Ai\Domain\MarkdownConverterInterface;

/**
 * Deterministic text-to-Markdown conversion. Every non-empty input line ends up
 * in the output (as a title, heading, list item or part of a paragraph), so the
 * result always contains the complete extracted content. The AI is not involved
 * here on purpose: a model may decide to summarize and drop information.
 */
final class PlainTextMarkdownConverter implements MarkdownConverterInterface
{
    public function convert(string $text, string $filename): string
    {
        $lines = $this->lines($text);

        if (count($lines) === 0) {
            return '';
        }

        $blocks = [];
        $paragraph = [];
        $titleUsed = false;

        foreach ($lines as $line) {
            if ($this->isListItem($line)) {
                $this->flushParagraph($blocks, $paragraph);
                $blocks[] = $this->formatListItem($line);
                $titleUsed = true;
                continue;
            }

            if (!$titleUsed) {
                $blocks[] = '# ' . $this->escape($line);
                $titleUsed = true;
                continue;
            }

            if ($this->isHeading($line)) {
                $this->flushParagraph($blocks, $paragraph);
                $blocks[] = '### ' . $this->escape($line);
                continue;
            }

            $paragraph[] = $line;

            if ($this->endsSentence($line)) {
                $this->flushParagraph($blocks, $paragraph);
            }
        }

        $this->flushParagraph($blocks, $paragraph);

        return implode("\n\n", $blocks);
    }

    /**
     * @return array<int, string>
     */
    private function lines(string $text): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_map('trim', explode("\n", $normalized));

        return array_values(array_filter($lines, static function (string $line): bool {
            return $line !== '';
        }));
    }

    private function isListItem(string $line): bool
    {
        return preg_match('/^(?:[-•*]|\d+[.)]|[A-Za-z][.)])\s+\S/u', $line) === 1;
    }

    private function formatListItem(string $line): string
    {
        // Ordered markers carry information (1., 2., a)), so keep them. Bullet
        // markers are normalized to the Markdown dash.
        if (preg_match('/^(\d+[.)]|[A-Za-z][.)])\s+(\S.*)$/u', $line, $matches) === 1) {
            return $matches[1] . ' ' . $this->escape($matches[2]);
        }

        return '- ' . $this->escape($this->stripListItemMarker($line));
    }

    private function stripListItemMarker(string $line): string
    {
        $stripped = preg_replace('/^(?:[-•*]|\d+[.)]|[A-Za-z][.)])\s+/u', '', $line);

        return $stripped === null ? $line : trim($stripped);
    }

    private function isHeading(string $line): bool
    {
        if (preg_match('/^¿/u', $line) === 1 || preg_match('/\?$/u', $line) === 1) {
            return true;
        }

        return strlen($line) <= 120 && preg_match('/:$/u', $line) === 1;
    }

    private function endsSentence(string $line): bool
    {
        return preg_match('/[.!?…:;]\s*$/u', $line) === 1;
    }

    private function escape(string $line): string
    {
        // Avoid turning a literal line into accidental Markdown syntax.
        return preg_match('/^[#>]/u', $line) === 1 ? '\\' . $line : $line;
    }

    /**
     * @param array<int, string> $blocks
     * @param array<int, string> $paragraph
     */
    private function flushParagraph(array &$blocks, array &$paragraph): void
    {
        if (count($paragraph) === 0) {
            return;
        }

        $text = implode(' ', $paragraph);
        $blocks[] = $this->escape($text);
        $paragraph = [];
    }
}
