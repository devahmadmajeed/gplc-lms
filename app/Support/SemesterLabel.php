<?php

namespace App\Support;

/** Semester numbers as Roman numerals in display text (e.g. Semester 2 → Semester II). */
final class SemesterLabel
{
    public static function toRoman(int $number): string
    {
        if ($number <= 0) {
            return '';
        }

        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];

        $out = '';
        foreach ($map as $value => $roman) {
            while ($number >= $value) {
                $out .= $roman;
                $number -= $value;
            }
        }

        return $out;
    }

    /** e.g. "LLB Semester 2" → "LLB Semester II" */
    public static function romanizeSemesterInText(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        return (string) preg_replace_callback(
            '/\b(Semester)\s+(\d+)\b/i',
            static fn (array $m): string => $m[1].' '.self::toRoman((int) $m[2]),
            $text,
        );
    }

    /** Enrollment sequence label, e.g. Semester-II (ledger / prior dues). */
    public static function enrollmentSequenceLabel(int $oneBasedIndex): string
    {
        return 'Semester-'.self::toRoman($oneBasedIndex);
    }
}
