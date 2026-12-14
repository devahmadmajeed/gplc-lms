<?php

namespace App\Support;

final class CourseFeedbackScale
{
    public const CHOICES = [
        'A' => 'Strongly Agree',
        'B' => 'Agree',
        'C' => 'Uncertain',
        'D' => 'Disagree',
        'E' => 'Strongly Disagree',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::CHOICES);
    }

    public static function label(string $code): string
    {
        return self::CHOICES[$code] ?? $code;
    }

    public static function isValid(string $code): bool
    {
        return array_key_exists($code, self::CHOICES);
    }
}
