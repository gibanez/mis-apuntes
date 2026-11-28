<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Search\Domain;

/**
 * Pure helper that turns matched text into a short, readable excerpt.
 */
final class SearchSnippet
{
    public static function make(string $text, string $term, int $length = 160): string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        if ($clean === '') {
            return '';
        }

        $total = mb_strlen($clean, 'UTF-8');

        if ($total <= $length) {
            return $clean;
        }

        $position = mb_stripos($clean, $term, 0, 'UTF-8');
        $start = $position === false ? 0 : max(0, $position - (int) floor($length / 3));
        $start = min($start, $total - $length);

        $excerpt = mb_substr($clean, $start, $length, 'UTF-8');

        return ($start > 0 ? '…' : '') . $excerpt . ($start + $length < $total ? '…' : '');
    }
}
