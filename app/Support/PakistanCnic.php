<?php

namespace App\Support;

/**
 * Pakistani CNIC: 13 digits displayed as 12345-1234567-1.
 */
final class PakistanCnic
{
    public static function digitsOnly(?string $input): string
    {
        if ($input === null) {
            return '';
        }

        return preg_replace('/\D+/', '', trim($input)) ?? '';
    }

    public static function format(?string $input): string
    {
        $digits = self::digitsOnly($input);
        if ($digits === '') {
            return '';
        }

        if (strlen($digits) > 13) {
            $digits = substr($digits, 0, 13);
        }

        if (strlen($digits) === 13) {
            return substr($digits, 0, 5).'-'.substr($digits, 5, 7).'-'.substr($digits, 12, 1);
        }

        if (strlen($digits) > 5) {
            return substr($digits, 0, 5).'-'.substr($digits, 5);
        }

        return $digits;
    }

    public static function display(?string $stored): string
    {
        if ($stored === null || trim($stored) === '') {
            return '';
        }

        $digits = self::digitsOnly($stored);
        if (strlen($digits) === 13) {
            return self::format($digits);
        }

        return trim($stored);
    }

    public static function normalizeForStorage(?string $input): ?string
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        $digits = self::digitsOnly($input);
        if (strlen($digits) === 13) {
            return self::format($digits);
        }

        $trimmed = trim($input);

        return $trimmed !== '' ? $trimmed : null;
    }
}
