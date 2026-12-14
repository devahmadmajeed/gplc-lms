<?php

namespace App\Http\Middleware;

use App\Support\PortalNamespace;
use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps each portal on its own URL prefix — never serve admin pages on /teacher/* or vice versa.
 */
class EnforcePortalNamespace
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();
        if ($routeName === null || $this->isPublicRoute($routeName)) {
            return $next($request);
        }

        if (str_starts_with($routeName, 'teacher.')) {
            return $this->handleTeacherNamespace($request, $next, $routeName);
        }

        if (str_starts_with($routeName, 'student.')) {
            return $this->handleStudentNamespace($request, $next);
        }

        if (str_starts_with($routeName, 'librarian.')) {
            return $this->handleLibrarianNamespace($request, $next);
        }

        return $this->handleAdminNamespace($request, $next, $routeName);
    }

    private function handleTeacherNamespace(Request $request, Closure $next, string $routeName): Response
    {
        if (PortalContext::isAuthenticated('teacher')) {
            Auth::shouldUse('teacher');

            return $next($request);
        }

        if (PortalContext::isAuthenticated('admin')) {
            $adminRoute = PortalNamespace::adminRouteForTeacher($routeName);
            if ($adminRoute !== null) {
                return redirect()->route($adminRoute, $request->route()->parameters());
            }

            return redirect()->route('dashboard');
        }

        if (PortalContext::isAuthenticated('librarian')) {
            return redirect()->route('librarian.dashboard');
        }

        return $next($request);
    }

    private function handleStudentNamespace(Request $request, Closure $next): Response
    {
        if (PortalContext::isAuthenticated('student')) {
            Auth::shouldUse('student');

            return $next($request);
        }

        if (PortalContext::isAuthenticated('admin')) {
            return redirect()->route('dashboard');
        }

        if (PortalContext::isAuthenticated('librarian')) {
            return redirect()->route('librarian.dashboard');
        }

        if (PortalContext::isAuthenticated('teacher')) {
            return redirect()->route('teacher.dashboard');
        }

        return $next($request);
    }

    private function handleLibrarianNamespace(Request $request, Closure $next): Response
    {
        if (PortalContext::isAuthenticated('librarian')) {
            Auth::shouldUse('librarian');

            return $next($request);
        }

        return $next($request);
    }

    private function handleAdminNamespace(Request $request, Closure $next, string $routeName): Response
    {
        if (PortalContext::isAuthenticated('admin')) {
            Auth::shouldUse('admin');

            return $next($request);
        }

        if (PortalNamespace::isStaffAcademicRoute($routeName) && PortalContext::isAuthenticated('teacher')) {
            $teacherRoute = PortalNamespace::teacherRouteForAdmin($routeName);
            if ($teacherRoute !== null) {
                return redirect()->route($teacherRoute, $request->route()->parameters());
            }

            return redirect()->route('teacher.dashboard');
        }

        return $next($request);
    }

    private function isPublicRoute(string $routeName): bool
    {
        return $routeName === 'login'
            || str_starts_with($routeName, 'login.')
            || $routeName === 'home'
            || str_starts_with($routeName, 'logout.');
    }
}
