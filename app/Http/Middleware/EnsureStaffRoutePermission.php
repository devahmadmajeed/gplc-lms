<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRoutePermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if ($user->isLibrarian()) {
            if ($user->canAccessRoute($routeName)) {
                return $next($request);
            }

            return redirect()
                ->route('librarian.dashboard')
                ->with('status', 'You do not have permission to access that area.');
        }

        if (! $user->isAssistant()) {
            return $next($request);
        }

        if ($user->canAccessRoute($routeName)) {
            return $next($request);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'You do not have permission to access that area.');
    }
}
