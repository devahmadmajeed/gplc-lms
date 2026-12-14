<?php

namespace App\Support;

use Carbon\Carbon;

final class LmsDueDate
{
    /** @deprecated Use timezone() — kept for backward compatibility */
    public const TIMEZONE = 'Asia/Karachi';

    public static function timezone(): string
    {
        $tz = config('lms.app_timezone');

        return is_string($tz) && $tz !== '' ? $tz : self::TIMEZONE;
    }

    public static function timezoneLabel(): string
    {
        $labels = config('lms.timezones', []);

        return $labels[self::timezone()] ?? self::timezone();
    }

    /** End of due day in institute timezone: 11:59:59 PM when time omitted. */
    public static function endOfDueDay(?string $dateYmd, ?string $time = null): ?Carbon
    {
        if ($dateYmd === null || trim($dateYmd) === '') {
            return null;
        }

        if ($time !== null && trim($time) !== '') {
            return Carbon::parse(trim($dateYmd).' '.trim($time), self::timezone());
        }

        return Carbon::parse(trim($dateYmd), self::timezone())->setTime(23, 59, 59);
    }

    public static function timeInputValue(?Carbon $dueAt): string
    {
        if ($dueAt === null) {
            return '23:59';
        }

        return $dueAt->timezone(self::timezone())->format('H:i');
    }
}
