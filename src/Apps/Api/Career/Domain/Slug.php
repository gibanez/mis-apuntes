<?php

declare(strict_types=1);

namespace Gaby\Apps\Api\Career\Domain;

/**
 * Builds stable, URL-safe slugs from names. No locale extension is needed:
 * the transliteration map is explicit so it behaves the same on every host.
 */
final class Slug
{
    public const MAX_LENGTH = 180;

    private const TRANSLITERATION = [
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'Ç' => 'C', 'ç' => 'c',
        'Đ' => 'D', 'đ' => 'd',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ñ' => 'N', 'ñ' => 'n',
        'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ý' => 'Y', 'ý' => 'y', 'ÿ' => 'y',
        'ß' => 'ss', 'Æ' => 'Ae', 'æ' => 'ae', 'Œ' => 'Oe', 'œ' => 'oe',
    ];

    private function __construct()
    {
    }

    public static function fromName(string $name): string
    {
        $value = strtr($name, self::TRANSLITERATION);
        $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
        $value = strtolower(trim((string) $value, '-'));

        if ($value === '') {
            $value = 'item';
        }

        return substr($value, 0, self::MAX_LENGTH);
    }

    /**
     * Resolves a unique slug, adding -2, -3, ... when the name is already used.
     * The uniqueness check is supplied by the caller so Domain stays pure.
     *
     * @param callable(string): bool $exists
     */
    public static function unique(string $name, callable $exists): string
    {
        $base = self::fromName($name);
        $slug = $base;
        $number = 2;

        while ($exists($slug)) {
            $suffix = '-' . $number;
            $slug = substr($base, 0, self::MAX_LENGTH - strlen($suffix)) . $suffix;
            $number++;
        }

        return $slug;
    }
}
