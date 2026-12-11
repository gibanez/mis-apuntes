<?php

declare(strict_types=1);

namespace Gaby\Shared\Persistence;

/**
 * Rewrites the handful of MySQL constructs used by the repositories into their
 * SQLite equivalents, so the exact same repository code runs on both engines:
 *
 * - `INSERT ... ON DUPLICATE KEY UPDATE col = VALUES(col)` -> `ON CONFLICT DO UPDATE SET col = excluded.col`
 * - `INSERT IGNORE INTO` -> `INSERT OR IGNORE INTO`
 * - `CONCAT_WS(' ', a, b)` -> `(a || ' ' || b)`
 *
 * Only `SqlitePdo` uses it; on MySQL the SQL reaches the driver untouched.
 */
final class SqliteQueryTranslator
{
    public static function translate(string $sql): string
    {
        $sql = self::translateUpsert($sql);
        $sql = (string) preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT OR IGNORE INTO', $sql);

        return self::translateConcatWs($sql);
    }

    private static function translateUpsert(string $sql): string
    {
        $keyword = 'ON DUPLICATE KEY UPDATE';
        $position = stripos($sql, $keyword);

        if ($position === false) {
            return $sql;
        }

        $insert = rtrim(substr($sql, 0, $position));
        $updates = substr($sql, $position + strlen($keyword));

        // SQLite allows omitting the conflict target on the last ON CONFLICT
        // clause, which matches MySQL's "any unique key" behaviour.
        $updates = (string) preg_replace(
            '/=\s*VALUES\s*\(\s*([A-Za-z0-9_]+)\s*\)/i',
            '= excluded.$1',
            $updates
        );

        return $insert . ' ON CONFLICT DO UPDATE SET ' . ltrim($updates);
    }

    private static function translateConcatWs(string $sql): string
    {
        $needle = 'CONCAT_WS(';
        $offset = 0;

        while (($start = stripos($sql, $needle, $offset)) !== false) {
            $open = $start + strlen($needle) - 1;
            $close = self::closingParenthesis($sql, $open);

            if ($close === null) {
                break;
            }

            $arguments = self::splitArguments(substr($sql, $open + 1, $close - $open - 1));
            $separator = trim((string) array_shift($arguments));
            $separator = trim($separator, "'\"");

            if ($arguments === []) {
                break;
            }

            $parts = array_map('trim', $arguments);
            $replacement = '(' . implode(" || '" . $separator . "' || ", $parts) . ')';

            $sql = substr($sql, 0, $start) . $replacement . substr($sql, $close + 1);
            $offset = $start + strlen($replacement);
        }

        return $sql;
    }

    private static function closingParenthesis(string $sql, int $open): ?int
    {
        $depth = 0;
        $length = strlen($sql);
        $quote = null;

        for ($index = $open; $index < $length; $index++) {
            $character = $sql[$index];

            if ($quote !== null) {
                if ($character === $quote) {
                    if ($index + 1 < $length && $sql[$index + 1] === $quote) {
                        $index++;
                        continue;
                    }

                    $quote = null;
                }

                continue;
            }

            if ($character === "'" || $character === '"') {
                $quote = $character;
                continue;
            }

            if ($character === '(') {
                $depth++;
                continue;
            }

            if ($character === ')') {
                $depth--;

                if ($depth === 0) {
                    return $index;
                }
            }
        }

        return null;
    }

    /**
     * @return string[]
     */
    private static function splitArguments(string $inner): array
    {
        $arguments = [];
        $current = '';
        $depth = 0;
        $quote = null;
        $length = strlen($inner);

        for ($index = 0; $index < $length; $index++) {
            $character = $inner[$index];

            if ($quote !== null) {
                $current .= $character;

                if ($character === $quote) {
                    if ($index + 1 < $length && $inner[$index + 1] === $quote) {
                        $current .= $inner[++$index];
                        continue;
                    }

                    $quote = null;
                }

                continue;
            }

            if ($character === "'" || $character === '"') {
                $quote = $character;
                $current .= $character;
                continue;
            }

            if ($character === '(') {
                $depth++;
                $current .= $character;
                continue;
            }

            if ($character === ')') {
                $depth--;
                $current .= $character;
                continue;
            }

            if ($character === ',' && $depth === 0) {
                $arguments[] = $current;
                $current = '';
                continue;
            }

            $current .= $character;
        }

        if (trim($current) !== '') {
            $arguments[] = $current;
        }

        return $arguments;
    }
}
