<?php

namespace App\Support;

class PsnFormatter
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', $value ?? '') ?? '';
    }

    public static function normalize(?string $value): ?string
    {
        $digits = self::digits($value);

        if (strlen($digits) !== 12) {
            return null;
        }

        return implode('-', str_split($digits, 4));
    }

    public static function mask(?string $value): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized === null) {
            return null;
        }

        $digits = self::digits($normalized);

        return substr($digits, 0, 4).'-****-'.substr($digits, 8, 4);
    }
}
