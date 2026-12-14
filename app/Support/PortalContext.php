<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Resolves which portal guard applies to the current request (URL-prefix based). */
class PortalContext
{
    /** @var list<string> */
    public const PORTAL_GUARDS = ['admin', 'librarian', 'teacher', 'student'];

    /** @return list<string> */
    public static function configuredGuards(): array
    {
        $guards = config('auth.guards', []);

        return array_values(array_filter(
            self::PORTAL_GUARDS,
            fn (string $guard): bool => array_key_exists($guard, $guards),
        ));
    }

    public static function isAuthenticated(string $guard): bool
    {
        if (! in_array($guard, self::configuredGuards(), true)) {
            return false;
        }

        return Auth::guard($guard)->check();
    }

    public static function anyAuthenticated(): bool
    {
        foreach (self::configuredGuards() as $guard) {
            if (Auth::guard($guard)->check()) {
                return true;
            }
        }

        return false;
    }

    public static function logoutAll(): void
    {
        foreach (self::configuredGuards() as $guard) {
            Auth::guard($guard)->logout();
        }
    }

    /** @return list<string> */
    public static function allowedGuardsForRoute(?string $routeName): array
    {
        if ($routeName === null || $routeName === '') {
            return ['admin'];
        }

        if (str_starts_with($routeName, 'student.')) {
            return ['student'];
        }

        if (str_starts_with($routeName, 'teacher.')) {
            return ['teacher'];
        }

        if (str_starts_with($routeName, 'librarian.')) {
            return ['librarian'];
        }

        return ['admin'];
    }

    public static function staffRoutePrefix(?Request $request = null): string
    {
        $request ??= request();
        $routeName = $request->route()?->getName() ?? '';

        return str_starts_with($routeName, 'teacher.') ? 'teacher.' : '';
    }

    /** Route name prefix for shared library controllers/views. */
    public static function libraryRoutePrefix(?Request $request = null): string
    {
        $request ??= request();
        $routeName = $request->route()?->getName() ?? '';

        if (str_starts_with($routeName, 'librarian.')) {
            return 'librarian.';
        }

        if (self::isAuthenticated('librarian') && ! self::isAuthenticated('admin')) {
            return 'librarian.';
        }

        return 'library.';
    }

    public static function activeGuard(?Request $request = null): ?string
    {
        $request ??= request();
        $allowed = self::allowedGuardsForRoute($request->route()?->getName());

        foreach ($allowed as $guard) {
            if (self::isAuthenticated($guard)) {
                return $guard;
            }
        }

        return null;
    }

    public static function activeUser(?Request $request = null)
    {
        $guard = self::activeGuard($request);

        return $guard !== null ? Auth::guard($guard)->user() : null;
    }
}
