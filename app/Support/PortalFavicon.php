<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Resolves the favicon asset for the active portal (admin, teacher, or student). */
class PortalFavicon
{
    /** @return 'admin'|'teacher'|'student'|'default' */
    public static function resolvePortal(?Request $request = null): string
    {
        $request ??= request();

        if ($request->routeIs('login')) {
            $portal = (string) $request->query('portal', 'admin');

            return match ($portal) {
                'teacher', 'student' => $portal,
                default => 'admin',
            };
        }

        $guard = PortalContext::activeGuard($request);
        if ($guard !== null) {
            return $guard;
        }

        $routeName = $request->route()?->getName();
        if (is_string($routeName) && $routeName !== '') {
            if (str_starts_with($routeName, 'student.')) {
                return 'student';
            }
            if (str_starts_with($routeName, 'teacher.')) {
                return 'teacher';
            }
        }

        return 'default';
    }

    public static function url(?Request $request = null): string
    {
        $portal = self::resolvePortal($request);
        $paths = config('lms.portal_favicons', []);
        $path = $paths[$portal] ?? $paths['default'] ?? '/favicons/default.svg';

        return asset($path);
    }
}
