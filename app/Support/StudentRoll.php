<?php

namespace App\Support;

use App\Models\StudentBatchEnrollment;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;

/**
 * Enrollment roll numbers are stored without the display prefix; UI shows prefix on login and lists.
 */
final class StudentRoll
{
    /** Display prefix including trailing hyphen (e.g. PLC-). */
    public static function prefix(): string
    {
        return InstituteBranding::rollNumberPrefix();
    }

    public static function normalize(?string $input): string
    {
        if ($input === null) {
            return '';
        }
        $t = trim($input);
        if ($t === '') {
            return '';
        }

        $pref = self::prefix();
        if ($pref !== '') {
            if (str_starts_with(strtoupper($t), strtoupper($pref))) {
                $t = trim(substr($t, strlen($pref)));

                return $t;
            }
            $bare = rtrim($pref, '-');
            if ($bare !== '' && preg_match('/^'.preg_quote($bare, '/').'-/i', $t) === 1) {
                $t = trim(substr($t, strlen($bare) + 1));

                return $t;
            }
        }

        return $t;
    }

    /** True when login input includes the institute roll prefix (e.g. PLC-101). */
    public static function inputIncludesDisplayPrefix(?string $input): bool
    {
        $t = trim((string) $input);
        if ($t === '') {
            return false;
        }

        $pref = self::prefix();
        if ($pref === '') {
            return true;
        }

        if (str_starts_with(strtoupper($t), strtoupper($pref))) {
            return trim(substr($t, strlen($pref))) !== '';
        }

        $bare = rtrim($pref, '-');
        if ($bare !== '' && preg_match('/^'.preg_quote($bare, '/').'-/i', $t) === 1) {
            return trim(substr($t, strlen($bare) + 1)) !== '';
        }

        return false;
    }

    public static function display(?string $storedRoll): string
    {
        $core = self::normalize($storedRoll);

        return $core === '' ? '—' : self::prefix().$core;
    }

    /** Default student portal password: roll number without institute prefix. */
    public static function defaultPortalPassword(?string $storedRoll): ?string
    {
        $core = self::normalize($storedRoll);

        return $core === '' ? null : $core;
    }

    /** Display with prefix, or null when there is no stored roll (for conditional UI). */
    public static function displayOrNull(?string $storedRoll): ?string
    {
        $core = self::normalize($storedRoll);

        return $core === '' ? null : self::prefix().$core;
    }

    public static function isNumericCore(string $core): bool
    {
        return $core !== '' && ctype_digit($core);
    }

    /** Sort key for roster ordering; numeric rolls sort by value (251000 after 25999). */
    public static function sortKey(?string $storedRoll): string
    {
        $core = self::normalize($storedRoll);
        if ($core === '') {
            return "\x7F";
        }
        if (self::isNumericCore($core)) {
            return "\x00".str_pad($core, 20, '0', STR_PAD_LEFT);
        }

        return "\x01".strtolower($core);
    }

    /**
     * Order a query by roll number (numeric when digits-only), then the raw roll string.
     *
     * @param  string  $rollExpr  Column or scalar subquery, e.g. `roll_no` or `(SELECT sbe.roll_no …)`
     */
    public static function applySqlOrderBy(
        Builder $query,
        string $rollExpr,
        string $direction = 'asc',
        ?Connection $connection = null,
    ): Builder {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $connection ??= $query->getConnection();
        $driver = $connection->getDriverName();

        $emptyFlag = "(CASE WHEN {$rollExpr} IS NULL OR TRIM({$rollExpr}) = '' THEN 1 ELSE 0 END)";
        $numericTest = self::sqlIsNumericRoll($rollExpr, $driver);
        $numericValue = self::sqlNumericRollValue($rollExpr, $driver);

        return $query
            ->orderByRaw("{$emptyFlag} asc")
            ->orderByRaw("CASE WHEN {$numericTest} THEN 0 ELSE 1 END asc")
            ->orderByRaw("{$numericValue} {$direction}")
            ->orderByRaw("{$rollExpr} {$direction}");
    }

    private static function sqlIsNumericRoll(string $column, string $driver): string
    {
        if ($driver === 'sqlite') {
            return "({$column} != '' AND {$column} GLOB '[0-9]*' AND {$column} NOT GLOB '*[^0-9]*')";
        }

        return "({$column} REGEXP '^[0-9]+$')";
    }

    private static function sqlNumericRollValue(string $column, string $driver): string
    {
        $test = self::sqlIsNumericRoll($column, $driver);
        if ($driver === 'sqlite') {
            return "CASE WHEN {$test} THEN CAST({$column} AS INTEGER) ELSE NULL END";
        }

        return "CASE WHEN {$test} THEN CAST({$column} AS UNSIGNED) ELSE NULL END";
    }

    /**
     * True when another active enrollment in the institute already uses this roll (normalized).
     *
     * @param  int|null  $ignoreEnrollmentId  Enrollment row to exclude (e.g. current record on edit).
     */
    public static function isActiveRollTakenInInstitute(string $normalizedRoll, int $instituteId, ?int $ignoreEnrollmentId = null): bool
    {
        if ($normalizedRoll === '') {
            return false;
        }

        $q = StudentBatchEnrollment::query()
            ->where('roll_no', $normalizedRoll)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->whereHas('batch', static fn ($bq) => $bq->where('institute_id', $instituteId));

        if ($ignoreEnrollmentId !== null) {
            $q->where('id', '!=', $ignoreEnrollmentId);
        }

        return $q->exists();
    }

    /**
     * True when some other student has an active enrollment with this roll in the institute.
     */
    public static function isActiveRollHeldByAnotherStudent(string $normalizedRoll, int $instituteId, int $excludeStudentId): bool
    {
        if ($normalizedRoll === '') {
            return false;
        }

        return StudentBatchEnrollment::query()
            ->where('roll_no', $normalizedRoll)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->whereHas('batch', static fn ($bq) => $bq->where('institute_id', $instituteId))
            ->where('student_id', '!=', $excludeStudentId)
            ->exists();
    }
}
