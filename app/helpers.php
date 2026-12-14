<?php

use App\Support\PortalContext;
use App\Support\StoredPublicPath;
use Illuminate\Support\Facades\Route;

if (! function_exists('stored_public_url')) {
    function stored_public_url(?string $path): ?string
    {
        return StoredPublicPath::url($path);
    }
}

if (! function_exists('staff_route')) {
    /** Admin/teacher shared features — keeps teachers on /teacher/* URLs. */
    function staff_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        $prefix = PortalContext::staffRoutePrefix();
        if ($prefix !== '') {
            $prefixed = $prefix.$name;
            if (Route::has($prefixed)) {
                return route($prefixed, $parameters, $absolute);
            }
        }

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('library_route')) {
    /**
     * Admin library lives at /library/* (library.*).
     * Librarian portal lives at /librarian/* (librarian.*).
     */
    function library_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        $name = str_starts_with($name, 'library.') ? substr($name, strlen('library.')) : $name;
        $name = str_starts_with($name, 'librarian.') ? substr($name, strlen('librarian.')) : $name;

        $prefix = PortalContext::libraryRoutePrefix();
        $prefixed = $prefix.$name;
        if (Route::has($prefixed)) {
            return route($prefixed, $parameters, $absolute);
        }

        return route('library.'.$name, $parameters, $absolute);
    }
}

if (! function_exists('portal_timetable_route')) {
    function portal_timetable_route(mixed $parameters = [], bool $absolute = true): string
    {
        $guard = PortalContext::activeGuard();

        return match ($guard) {
            'student' => route('student.timetable', $parameters, $absolute),
            'teacher' => route('teacher.timetable', $parameters, $absolute),
            default => route('timetable.index', $parameters, $absolute),
        };
    }
}
