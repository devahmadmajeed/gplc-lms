<?php

namespace App\Http\Middleware;

use App\Support\StudentRollPassword;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Laravel parses "role:admin,teacher" as multiple middleware parameters ("admin", "teacher"), not one string.
     * Variadic segments are merged (and each segment may still be comma-separated).
     */
    public function handle(Request $request, Closure $next, string ...$roleSegments): Response
    {
        $user = $request->user();
        if ($user === null) {
            if ($request->routeIs('teacher.*')) {
                return redirect()->route('login', ['portal' => 'teacher']);
            }
            if ($request->routeIs('student.*')) {
                return redirect()->route('login', ['portal' => 'student']);
            }

            return redirect()->route('login');
        }

        $allowed = [];
        foreach ($roleSegments as $segment) {
            foreach (array_map('trim', explode(',', $segment)) as $role) {
                if ($role !== '') {
                    $allowed[] = $role;
                }
            }
        }
        $allowed = array_values(array_unique($allowed));

        if ($allowed === [] || ! in_array($user->role, $allowed, true)) {
            if ($user->role === 'teacher') {
                return redirect()
                    ->route('teacher.dashboard')
                    ->with('status', 'That area is only for administrators.');
            }

            if ($user->role === 'student') {
                return redirect()
                    ->to(StudentRollPassword::portalHome($user))
                    ->with('status', 'That area is only for staff.');
            }

            if ($user->role === 'assistant' || $user->role === 'librarian') {
                return redirect()
                    ->route($user->role === 'librarian' ? 'librarian.dashboard' : 'dashboard')
                    ->with('status', 'That page is not available for your account type.');
            }

            return redirect()
                ->route('dashboard')
                ->with('status', 'That page is not available for your account type.');
        }

        if ($user->role === 'teacher' && method_exists($user, 'hasResigned') && $user->hasResigned()) {
            auth()->guard('teacher')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login', ['portal' => 'teacher'])
                ->withErrors(['name' => 'This teacher account has been marked as resigned and can no longer sign in.']);
        }

        return $next($request);
    }
}
