<?php

use App\Http\Middleware\EnforceIdleSessionTimeout;
use App\Http\Middleware\EnforcePortalNamespace;
use App\Http\Middleware\EnsureStaffRoutePermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\NormalizeDisplayDateInputs;
use App\Http\Middleware\PreventAuthenticatedPageCache;
use App\Http\Middleware\RequireStudentPasswordChange;
use App\Http\Middleware\UseAuthGuard;
use App\Http\Middleware\VerifyEnquiryApiKey;
use App\Support\PortalContext;
use App\Support\StudentRollPassword;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

require_once __DIR__.'/../app/helpers.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->routeIs('teacher.*', 'login.teacher*', 'librarian.*')) {
                return route('login', ['portal' => 'teacher']);
            }
            if ($request->routeIs('student.*', 'login.student*')) {
                return route('login', ['portal' => 'student']);
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->routeIs('login') && $request->query('portal') === 'student' && PortalContext::isAuthenticated('student')) {
                return StudentRollPassword::portalHome(auth('student')->user());
            }
            if ($request->routeIs('login') && $request->query('portal') === 'teacher' && PortalContext::isAuthenticated('teacher')) {
                return route('teacher.dashboard');
            }
            if ($request->routeIs('login') && $request->query('portal') === 'teacher' && PortalContext::isAuthenticated('librarian')) {
                return route('librarian.dashboard');
            }
            if ($request->routeIs('login.student*') && PortalContext::isAuthenticated('student')) {
                return StudentRollPassword::portalHome(auth('student')->user());
            }
            if ($request->routeIs('login.teacher*') && PortalContext::isAuthenticated('teacher')) {
                return route('teacher.dashboard');
            }
            if ($request->routeIs('login.teacher*') && PortalContext::isAuthenticated('librarian')) {
                return route('librarian.dashboard');
            }
            if ($request->routeIs('login*', 'home') && PortalContext::isAuthenticated('admin')) {
                return route('dashboard');
            }

            if (PortalContext::isAuthenticated('teacher')) {
                return route('teacher.dashboard');
            }
            if (PortalContext::isAuthenticated('admin')) {
                return route('dashboard');
            }
            if (PortalContext::isAuthenticated('librarian')) {
                return route('librarian.dashboard');
            }
            if (PortalContext::isAuthenticated('student')) {
                return StudentRollPassword::portalHome(auth('student')->user());
            }

            return route('login');
        });
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'staff.permission' => EnsureStaffRoutePermission::class,
            'use.guard' => UseAuthGuard::class,
            'portal.enforce' => EnforcePortalNamespace::class,
            'student.password' => RequireStudentPasswordChange::class,
            'enquiry.api' => VerifyEnquiryApiKey::class,
        ]);
        $middleware->prependToPriorityList(EnforcePortalNamespace::class, EnforceIdleSessionTimeout::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnforcePortalNamespace::class);
        $middleware->web(append: [
            NormalizeDisplayDateInputs::class,
            EnforceIdleSessionTimeout::class,
            PreventAuthenticatedPageCache::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
