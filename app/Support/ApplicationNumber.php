<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Institute;
use Illuminate\Support\Facades\DB;

final class ApplicationNumber
{
    public const DEFAULT_START = 1000260011;

    public static function startFor(Institute $institute): int
    {
        return max(1, (int) ($institute->application_number_start ?? self::DEFAULT_START));
    }

    public static function nextFor(Institute $institute): string
    {
        $start = self::startFor($institute);
        $highestAssigned = Enquiry::query()
            ->where('institute_id', $institute->id)
            ->whereNotNull('application_number')
            ->pluck('application_number')
            ->map(function (mixed $number): int {
                $value = trim((string) $number);

                return ctype_digit($value) ? (int) $value : 0;
            })
            ->max() ?? 0;

        return (string) max($start, $highestAssigned + 1);
    }

    public static function allocate(int $instituteId): string
    {
        return DB::transaction(function () use ($instituteId): string {
            $institute = Institute::query()->whereKey($instituteId)->lockForUpdate()->firstOrFail();

            return self::nextFor($institute);
        });
    }

    public static function ensureAssigned(Enquiry $enquiry): string
    {
        if (filled($enquiry->application_number)) {
            return (string) $enquiry->application_number;
        }

        $number = self::allocate((int) $enquiry->institute_id);
        $enquiry->application_number = $number;
        $enquiry->save();

        return $number;
    }
}
