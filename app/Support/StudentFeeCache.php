<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Versioned cache for per-student fee figures (outstanding balance, etc.).
 *
 * Each student has a monotonic version counter. Any fee charge/payment change bumps
 * the version so cached keys with an old version are never read again.
 */
final class StudentFeeCache
{
    private const VERSION_TTL_DAYS = 30;

    public static function enabled(): bool
    {
        return (bool) config('lms.student_fee_cache.enabled', true);
    }

    public static function ttlSeconds(): int
    {
        return max(60, (int) config('lms.student_fee_cache.ttl_seconds', 3600));
    }

    public static function versionKey(int $studentId): string
    {
        return 'student:'.$studentId.':fee_ver';
    }

    public static function version(int $studentId): int
    {
        if (! self::enabled() || $studentId <= 0) {
            return 0;
        }

        return (int) Cache::get(self::versionKey($studentId), 0);
    }

    /**
     * Invalidate cached fee slices for a student after the DB transaction commits.
     */
    public static function bump(int $studentId): void
    {
        if (! self::enabled() || $studentId <= 0) {
            return;
        }

        DB::afterCommit(function () use ($studentId): void {
            $key = self::versionKey($studentId);
            if (Cache::has($key)) {
                Cache::increment($key);
            } else {
                Cache::put($key, 1, now()->addDays(self::VERSION_TTL_DAYS));
            }
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function remember(int $studentId, string $slice, callable $callback): mixed
    {
        if (! self::enabled() || $studentId <= 0) {
            return $callback();
        }

        $version = self::version($studentId);
        $key = 'student:'.$studentId.':'.$slice.':v'.$version;

        return Cache::remember($key, self::ttlSeconds(), $callback);
    }

    public static function rememberOutstanding(int $instituteId, int $studentId, callable $callback): float
    {
        $value = self::remember($studentId, 'outstanding:'.$instituteId, $callback);

        return round((float) $value, 2);
    }
}
