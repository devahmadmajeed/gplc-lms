<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session after configured idle time (default 2 hours). */
class EnforceIdleSessionTimeout
{
    public const SESSION_KEY = 'lms.last_activity';

    public function handle(Request $request, Closure $next): Response
    {
        if (! PortalContext::anyAuthenticated()) {
            return $next($request);
        }

        $idleMinutes = max(1, (int) config('lms.session_idle_minutes', 120));
        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if ($lastActivity !== null && Carbon::createFromTimestamp((int) $lastActivity)->addMinutes($idleMinutes)->isPast()) {
            return $this->timeoutResponse($request, $idleMinutes);
        }

        $request->session()->put(self::SESSION_KEY, now()->timestamp);

        return $next($request);
    }

    private function timeoutResponse(Request $request, int $idleMinutes): Response
    {
        PortalContext::logoutAll();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $loginUrl = match (true) {
            $request->routeIs('teacher.*') => route('login', ['portal' => 'teacher']),
            $request->routeIs('student.*') => route('login', ['portal' => 'student']),
            default => route('login'),
        };

        $hours = intdiv($idleMinutes, 60);
        $minutes = $idleMinutes % 60;
        $duration = $hours > 0
            ? ($minutes > 0 ? "{$hours} hours {$minutes} minutes" : "{$hours} hours")
            : "{$idleMinutes} minutes";

        return redirect()->to($loginUrl)
            ->with('session_expired', true)
            ->with('status', "Your session ended after {$duration} of inactivity. Please sign in again.")
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }
}
