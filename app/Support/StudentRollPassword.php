<?php

namespace App\Support;

use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * Students whose sign-in password is still their roll number must set a new one
 * before the rest of the student LMS is available.
 */
final class StudentRollPassword
{
    public static function mustChange(User $user): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        $request = request();
        $cacheKey = 'student_roll_password.'.$user->id;
        if ($request->attributes->has($cacheKey)) {
            return (bool) $request->attributes->get($cacheKey);
        }

        $must = self::resolve($user);
        $request->attributes->set($cacheKey, $must);

        return $must;
    }

    public static function portalHome(?Authenticatable $user): string
    {
        if ($user instanceof User && self::mustChange($user)) {
            return route('student.password-setup');
        }

        return route('student.dashboard');
    }

    public static function matchesRoll(User $user, string $plain): bool
    {
        $plain = trim($plain);
        if ($plain === '') {
            return false;
        }

        foreach (self::rollCandidates($user) as $roll) {
            if (strcasecmp($plain, $roll) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public static function rollCandidates(User $user): array
    {
        $student = Student::query()
            ->where('user_id', $user->id)
            ->with('currentEnrollment')
            ->first();

        $stored = $student?->currentEnrollment?->roll_no;
        $core = StudentRoll::defaultPortalPassword($stored);
        if ($core === null || $core === '') {
            return [];
        }

        $candidates = [$core];
        $display = StudentRoll::displayOrNull($stored);
        if ($display !== null && strcasecmp($display, $core) !== 0) {
            $candidates[] = $display;
        }

        return $candidates;
    }

    private static function resolve(User $user): bool
    {
        $candidates = self::rollCandidates($user);
        if ($candidates === []) {
            return false;
        }

        $portal = trim((string) ($user->portal_password ?? ''));
        if ($portal !== '') {
            foreach ($candidates as $roll) {
                if (strcasecmp($portal, $roll) === 0) {
                    return true;
                }
            }

            return false;
        }

        foreach ($candidates as $roll) {
            if (Hash::check($roll, (string) $user->password)) {
                return true;
            }
        }

        return false;
    }
}
