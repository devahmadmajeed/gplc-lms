<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Institute-wide dates: e.g. 02 July 2026 in UI; Y-m-d in the database.
 */
final class LmsDate
{
    public static function dateFormat(): string
    {
        return (string) config('lms.date_display_format', 'd F Y');
    }

    public static function dateTimeFormat(): string
    {
        return (string) config('lms.datetime_display_format', 'd F Y, h:i A');
    }

    public static function dateTime24Format(): string
    {
        return (string) config('lms.datetime_24_display_format', 'd F Y, H:i');
    }

    public static function dateTimeSecondsFormat(): string
    {
        return (string) config('lms.datetime_seconds_display_format', 'd F Y, h:i:s A');
    }

    public static function shortDateFormat(): string
    {
        return (string) config('lms.short_date_display_format', 'd M');
    }

    public static function format(CarbonInterface|string|null $value, ?string $format = null): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $carbon = $value instanceof CarbonInterface
            ? $value->copy()
            : Carbon::parse($value);

        return $carbon->timezone(LmsDueDate::timezone())->format($format ?? self::dateFormat());
    }

    public static function formatDateTime(CarbonInterface|string|null $value): string
    {
        return self::format($value, self::dateTimeFormat());
    }

    public static function formatDateTime24(CarbonInterface|string|null $value): string
    {
        return self::format($value, self::dateTime24Format());
    }

    public static function formatDateTimeSeconds(CarbonInterface|string|null $value): string
    {
        return self::format($value, self::dateTimeSecondsFormat());
    }

    public static function toCarbon(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        $carbon = $value instanceof CarbonInterface
            ? $value->copy()
            : Carbon::parse($value);

        return $carbon->timezone(LmsDueDate::timezone());
    }

    /** Value for a text date input (e.g. 02 July 2026) from storage or Carbon. */
    public static function toInputDisplay(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return self::format(Carbon::parse($value));
        }

        return self::format($value);
    }

    /**
     * Parse a display date (e.g. 02 July 2026, legacy 15/03/2026, or Y-m-d) to storage format.
     */
    public static function displayToStorage(?string $display): ?string
    {
        $display = trim((string) $display);
        if ($display === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $display)) {
            return $display;
        }

        if (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $display, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            if (! checkdate($month, $day, $year)) {
                return null;
            }

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $display, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            if (! checkdate($month, $day, $year)) {
                return null;
            }

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $display, $m)) {
            try {
                $parsed = Carbon::createFromFormat('j F Y', sprintf('%s %s %s', $m[1], $m[2], $m[3]));

                return $parsed->format('Y-m-d');
            } catch (\Throwable) {
                try {
                    $parsed = Carbon::createFromFormat('d F Y', sprintf('%s %s %s', $m[1], $m[2], $m[3]));

                    return $parsed->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * Accept display or storage format from HTTP input.
     */
    public static function normalizeInput(?string $raw): ?string
    {
        return self::displayToStorage($raw);
    }
}
