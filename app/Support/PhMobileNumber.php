<?php

namespace App\Support;

/**
 * Normalizes Philippine mobile numbers to the 09XXXXXXXXX format.
 */
final class PhMobileNumber
{
    public const string PATTERN = '/^(?:\+?63|0)9\d{9}$/';

    public static function isValid(?string $number): bool
    {
        return $number !== null && preg_match(self::PATTERN, self::strip($number)) === 1;
    }

    public static function normalize(?string $number): ?string
    {
        if (! self::isValid($number)) {
            return null;
        }

        return '0'.substr(self::strip($number), -10);
    }

    private static function strip(string $number): string
    {
        return preg_replace('/[\s\-()]/', '', $number) ?? '';
    }
}
