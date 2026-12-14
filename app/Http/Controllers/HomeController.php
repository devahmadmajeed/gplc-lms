<?php

namespace App\Http\Controllers;

use App\Support\PortalContext;
use App\Support\StudentRollPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $portal = $request->query('portal', 'admin');
        if (! in_array($portal, ['student', 'teacher', 'admin'], true)) {
            $portal = 'admin';
        }

        $guard = match ($portal) {
            'student' => 'student',
            'teacher' => 'teacher',
            default => 'admin',
        };

        if (PortalContext::isAuthenticated($guard)) {
            if ($portal === 'student') {
                return redirect()->to(StudentRollPassword::portalHome(auth('student')->user()));
            }

            return redirect()->route(match ($portal) {
                'teacher' => 'teacher.dashboard',
                default => 'dashboard',
            });
        }

        // Librarians sign in via the teacher portal link on their own guard.
        if ($portal === 'teacher' && PortalContext::isAuthenticated('librarian')) {
            return redirect()->route('librarian.dashboard');
        }

        return view('welcome', [
            'portal' => $portal,
            'formAction' => match ($portal) {
                'student' => route('login.student.store'),
                'teacher' => route('login.teacher.store'),
                default => route('login.store'),
            },
        ]);
    }
}
