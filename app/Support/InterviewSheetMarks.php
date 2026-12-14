<?php

namespace App\Support;

final class InterviewSheetMarks
{
    /** Accepts e.g. 980, 70, or 70/2000 (optional spaces around slash). */
    public const PATTERN = '/^\d+(\s*\/\s*\d+)?$/';

    public static function isValid(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return true;
        }

        return (bool) preg_match(self::PATTERN, $trimmed);
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d+)\s*\/\s*(\d+)$/', $trimmed, $matches)) {
            return $matches[1].'/'.$matches[2];
        }

        return $trimmed;
    }

    /**
     * @return array{score: int, denominator: int|null}|null
     */
    public static function parse(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d+)\s*\/\s*(\d+)$/', $trimmed, $matches)) {
            return [
                'score' => (int) $matches[1],
                'denominator' => (int) $matches[2],
            ];
        }

        if (preg_match('/^\d+$/', $trimmed)) {
            return [
                'score' => (int) $trimmed,
                'denominator' => null,
            ];
        }

        return null;
    }

    public static function exceedsTotal(?string $value, ?string $configuredTotal): bool
    {
        $parsed = self::parse($value);
        if ($parsed === null) {
            return false;
        }

        // Equal to the total is allowed; only values above the max are rejected.
        if ($parsed['denominator'] !== null && $parsed['score'] > $parsed['denominator']) {
            return true;
        }

        $configuredTotal = trim((string) ($configuredTotal ?? ''));
        if ($configuredTotal !== '' && ctype_digit($configuredTotal) && $parsed['score'] > (int) $configuredTotal) {
            return true;
        }

        return false;
    }
}
