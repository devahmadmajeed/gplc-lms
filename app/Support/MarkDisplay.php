<?php

namespace App\Support;

final class MarkDisplay
{
    public static function format(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $rounded = round((float) $value, 2);
        if (fmod($rounded, 1.0) === 0.0) {
            return (string) (int) $rounded;
        }

        return rtrim(rtrim(sprintf('%.2f', $rounded), '0'), '.');
    }
}
