<?php

declare(strict_types=1);

namespace App\Services\Rapor;

final class NamaNormalizer
{
    public static function normalize(?string $nama): string
    {
        $value = mb_strtoupper(trim((string) $nama));
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    public static function sama(?string $a, ?string $b): bool
    {
        $left = self::normalize($a);
        $right = self::normalize($b);

        return $left !== '' && $left === $right;
    }
}
