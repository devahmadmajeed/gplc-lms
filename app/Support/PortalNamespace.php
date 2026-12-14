<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/** Maps admin vs teacher URLs so each portal stays on its own path prefix. */
class PortalNamespace
{
    private const STAFF_ACADEMIC_PREFIXES = [
        'course-outlines.',
        'important-materials.',
        'assignments.',
        'quizzes.',
        'online-classes.',
        'attendance.',
        'assignment-submissions.',
        'quiz-submissions.',
    ];

    private const ROUTE_ALIASES = [
        'timetable.index' => 'teacher.timetable',
        'teacher.timetable' => 'timetable.index',
    ];

    public static function isStaffAcademicRoute(?string $routeName): bool
    {
        if ($routeName === null || $routeName === '') {
            return false;
        }

        if ($routeName === 'timetable.index' || str_starts_with($routeName, 'timetable.documents.')) {
            return true;
        }

        foreach (self::STAFF_ACADEMIC_PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function teacherRouteForAdmin(?string $adminRouteName): ?string
    {
        if ($adminRouteName === null || $adminRouteName === '') {
            return null;
        }

        if (isset(self::ROUTE_ALIASES[$adminRouteName])) {
            $mapped = self::ROUTE_ALIASES[$adminRouteName];
            if (Route::has($mapped)) {
                return $mapped;
            }
        }

        $teacherName = 'teacher.'.$adminRouteName;

        return Route::has($teacherName) ? $teacherName : null;
    }

    public static function adminRouteForTeacher(?string $teacherRouteName): ?string
    {
        if ($teacherRouteName === null || $teacherRouteName === '' || ! str_starts_with($teacherRouteName, 'teacher.')) {
            return null;
        }

        if (isset(self::ROUTE_ALIASES[$teacherRouteName])) {
            $mapped = self::ROUTE_ALIASES[$teacherRouteName];
            if (Route::has($mapped)) {
                return $mapped;
            }
        }

        $adminName = substr($teacherRouteName, strlen('teacher.'));

        return Route::has($adminName) ? $adminName : null;
    }
}
