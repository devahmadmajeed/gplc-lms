<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\StudentRollPassword;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Blocks the student LMS until a roll-number password has been replaced. */
class RequireStudentPasswordChange
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('student')->user();
        if (! $user instanceof User || ! $user->isStudent()) {
            return $next($request);
        }

        if ($request->routeIs('student.password-setup', 'student.password-setup.update')) {
            return $next($request);
        }

        if (StudentRollPassword::mustChange($user)) {
            return redirect()->route('student.password-setup');
        }

        return $next($request);
    }
}
