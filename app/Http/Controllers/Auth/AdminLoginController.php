<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceIdleSessionTimeout;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Support\StudentRoll;
use App\Support\StudentRollPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Session-based login with separate URLs and guards per portal (admin / teacher / student).
 */
class AdminLoginController extends Controller
{
    private const PORTAL_ADMIN = 'admin';

    private const PORTAL_TEACHER = 'teacher';

    private const PORTAL_STUDENT = 'student';

    public function createAdmin(): View
    {
        return $this->createPortal(self::PORTAL_ADMIN);
    }

    public function createTeacher(): View
    {
        return $this->createPortal(self::PORTAL_TEACHER);
    }

    public function createStudent(): View
    {
        return $this->createPortal(self::PORTAL_STUDENT);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        return $this->storeStaffPortal($request);
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $librarian = $this->resolveUserByLoginName($data['name'], 'librarian');
        if ($librarian !== null && Hash::check($data['password'], $librarian->password)) {
            Auth::guard('librarian')->login($librarian, $request->boolean('remember'));
            $request->session()->regenerate();
            $request->session()->put(EnforceIdleSessionTimeout::SESSION_KEY, now()->timestamp);

            return $this->redirectAfterPortalLogin($request, route('librarian.dashboard'));
        }

        return $this->storePortal($request, self::PORTAL_TEACHER);
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'roll_no' => ['required', 'string', 'max:48'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ]);

        if (StudentRoll::prefix() !== '' && ! StudentRoll::inputIncludesDisplayPrefix($data['roll_no'])) {
            throw ValidationException::withMessages([
                'roll_no' => 'Enter your roll number with the required '.StudentRoll::prefix().' prefix (e.g. '.StudentRoll::display('101').').',
            ]);
        }

        $norm = StudentRoll::normalize($data['roll_no']);
        if ($norm === '') {
            throw ValidationException::withMessages([
                'roll_no' => 'Enter a valid roll number.',
            ]);
        }

        $enrollments = StudentBatchEnrollment::query()
            ->join('batches', 'batches.id', '=', 'student_batch_enrollments.batch_id')
            ->join('students', 'students.id', '=', 'student_batch_enrollments.student_id')
            ->where('student_batch_enrollments.roll_no', $norm)
            ->where('student_batch_enrollments.status', 'active')
            ->whereNull('student_batch_enrollments.left_on')
            ->whereColumn('students.institute_id', 'batches.institute_id')
            ->select('student_batch_enrollments.*')
            ->with(['student.user', 'batch'])
            ->orderByDesc('student_batch_enrollments.id')
            ->get();

        $enrollment = $enrollments->first(function (StudentBatchEnrollment $e): bool {
            $e->student?->loadMissing('currentEnrollment');
            $cur = $e->student?->currentEnrollment;

            return $cur !== null && (int) $cur->id === (int) $e->id;
        }) ?? $enrollments->first();

        if ($enrollment === null || $enrollment->student === null) {
            throw ValidationException::withMessages([
                'roll_no' => 'These credentials do not match our records.',
            ]);
        }

        $user = $enrollment->student->user;
        if ($user === null || $user->role !== 'student') {
            throw ValidationException::withMessages([
                'roll_no' => 'Student portal login is not set up for this roll number. Ask your institute staff to save portal credentials on your profile.',
            ]);
        }

        $email = trim((string) $user->email);
        if ($email === '') {
            throw ValidationException::withMessages([
                'roll_no' => 'This student account has no email on file. Ask staff to save portal login again on the student profile.',
            ]);
        }

        $guard = $this->guardForPortal(self::PORTAL_STUDENT);

        if (! Auth::guard($guard)->attempt([
            'email' => $email,
            'password' => $data['password'],
        ], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'roll_no' => 'These credentials do not match our records.',
            ]);
        }

        $authenticated = Auth::guard($guard)->user();
        if ($authenticated === null || $authenticated->role !== 'student') {
            Auth::guard($guard)->logout();

            throw ValidationException::withMessages([
                'roll_no' => $this->wrongPortalMessage(self::PORTAL_STUDENT),
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put(EnforceIdleSessionTimeout::SESSION_KEY, now()->timestamp);

        $mustChangePassword = StudentRollPassword::mustChange($authenticated);

        return $this->redirectAfterPortalLogin($request, StudentRollPassword::portalHome($authenticated))
            ->with('student_show_login_alerts', ! $mustChangePassword);
    }

    public function destroyAdmin(Request $request): RedirectResponse
    {
        return $this->destroyForGuard($request, 'admin');
    }

    public function destroyLibrarian(Request $request): RedirectResponse
    {
        return $this->destroyForGuard($request, 'librarian');
    }

    public function destroyTeacher(Request $request): RedirectResponse
    {
        return $this->destroyForGuard($request, 'teacher');
    }

    public function destroyStudent(Request $request): RedirectResponse
    {
        return $this->destroyForGuard($request, 'student');
    }

    private function createPortal(string $portal): View
    {
        return view('auth.login', [
            'portal' => $portal,
            'formAction' => match ($portal) {
                self::PORTAL_TEACHER => route('login.teacher.store'),
                self::PORTAL_STUDENT => route('login.student.store'),
                default => route('login.store'),
            },
        ]);
    }

    private function storePortal(Request $request, string $expectedRole): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = $this->resolveUserByLoginName($data['name'], $expectedRole);

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'name' => 'These credentials do not match our records.',
            ]);
        }

        if ($user->role !== $expectedRole) {
            throw ValidationException::withMessages([
                'name' => $this->wrongPortalMessage($expectedRole),
            ]);
        }

        if ($expectedRole === self::PORTAL_TEACHER && $user->hasResigned()) {
            throw ValidationException::withMessages([
                'name' => 'This teacher account has been marked as resigned and can no longer sign in.',
            ]);
        }

        $guard = $this->guardForPortal($expectedRole);
        Auth::guard($guard)->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put(EnforceIdleSessionTimeout::SESSION_KEY, now()->timestamp);

        $home = match ($expectedRole) {
            self::PORTAL_TEACHER => route('teacher.dashboard'),
            self::PORTAL_STUDENT => route('student.dashboard'),
            default => route('dashboard'),
        };

        return $this->redirectAfterPortalLogin($request, $home);
    }

    private function storeStaffPortal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = $this->resolveStaffByLoginName($data['name']);

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'name' => 'These credentials do not match our records.',
            ]);
        }

        if ($user->isLibrarian()) {
            throw ValidationException::withMessages([
                'name' => 'Librarians should use the teacher sign-in page.',
            ]);
        }

        if (! $user->isStaff()) {
            throw ValidationException::withMessages([
                'name' => $this->wrongPortalMessage(self::PORTAL_ADMIN),
            ]);
        }

        Auth::guard('admin')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put(EnforceIdleSessionTimeout::SESSION_KEY, now()->timestamp);

        return $this->redirectAfterPortalLogin($request, route('dashboard'));
    }

    /** Always land on the portal home — ignore stale url.intended from another portal (e.g. /student). */
    private function redirectAfterPortalLogin(Request $request, string $url): RedirectResponse
    {
        $request->session()->forget('url.intended');

        return redirect($url);
    }

    private function destroyForGuard(Request $request, string $guard): RedirectResponse
    {
        Auth::guard($guard)->logout();
        $request->session()->regenerateToken();

        $redirect = match ($guard) {
            'student' => redirect()->route('login', ['portal' => 'student']),
            'teacher' => redirect()->route('login', ['portal' => 'teacher']),
            'librarian' => redirect()->route('login', ['portal' => 'teacher']),
            default => redirect()->route('login'),
        };

        return $redirect->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function guardForPortal(string $portal): string
    {
        return match ($portal) {
            self::PORTAL_TEACHER => 'teacher',
            self::PORTAL_STUDENT => 'student',
            default => 'admin',
        };
    }

    private function resolveUserByLoginName(string $name, string $role): ?User
    {
        $normalized = mb_strtolower(trim($name));
        if ($normalized === '') {
            return null;
        }

        $candidates = User::query()
            ->where('role', $role)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
            ->get();

        if ($candidates->count() > 1) {
            throw ValidationException::withMessages([
                'name' => 'More than one account matches this name. Ask your institute administrator to resolve the duplicate.',
            ]);
        }

        return $candidates->first();
    }

    private function resolveStaffByLoginName(string $name): ?User
    {
        $normalized = mb_strtolower(trim($name));
        if ($normalized === '') {
            return null;
        }

        $candidates = User::query()
            ->whereIn('role', ['admin', 'assistant', 'librarian'])
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
            ->get();

        if ($candidates->count() > 1) {
            throw ValidationException::withMessages([
                'name' => 'More than one staff account matches this name. Ask your institute administrator to resolve the duplicate.',
            ]);
        }

        return $candidates->first();
    }

    private function wrongPortalMessage(string $expectedRole): string
    {
        return match ($expectedRole) {
            self::PORTAL_ADMIN => 'This sign-in is for administrators only. Teachers and librarians should use the teacher sign-in page; students should use the student sign-in page.',
            self::PORTAL_TEACHER => 'This sign-in is for teachers and librarians only. Use the administrator or student sign-in page for your account type.',
            self::PORTAL_STUDENT => 'This sign-in is for students only. Use the administrator or teacher sign-in page for your account type.',
            default => 'Your account cannot sign in here.',
        };
    }
}
