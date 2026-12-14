<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PortalCredentials;
use App\Support\StaffPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsStaffUserController extends Controller
{
    public function index(): View
    {
        $this->assertCanManageStaff();

        $staffUsers = User::query()
            ->whereIn('role', ['admin', 'assistant'])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('lms.settings.users.index', [
            'staffUsers' => $staffUsers,
            'permissionLabels' => StaffPermissions::labels(),
        ]);
    }

    public function create(): View
    {
        $this->assertCanManageStaff();

        return view('lms.settings.users.create', [
            'permissionLabels' => StaffPermissions::labels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertCanManageStaff();

        $data = $this->validatedStaff($request);
        $plain = $this->resolvePlainPassword($data['password'] ?? null);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'permissions' => $data['role'] === 'assistant' ? $data['permissions'] : null,
        ]);
        PortalCredentials::applyPassword($user, $plain);
        $user->save();

        return redirect()
            ->route('settings.users.edit', $user)
            ->with('status', 'Staff account created.')
            ->with('new_staff_credentials', [
                'name' => $user->name,
                'password' => $plain,
                'role' => $user->role,
            ]);
    }

    public function edit(User $user): View
    {
        $this->assertCanManageStaff();
        $this->assertStaffAccount($user);

        return view('lms.settings.users.edit', [
            'staffUser' => $user,
            'permissionLabels' => StaffPermissions::labels(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->assertCanManageStaff();
        $this->assertStaffAccount($user);

        $data = $this->validatedStaff($request, $user);

        if ($user->id === auth()->id() && $data['role'] !== 'admin' && ! $this->anotherAdminExists($user->id)) {
            throw ValidationException::withMessages([
                'role' => 'You cannot remove the last administrator account.',
            ]);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'permissions' => $data['role'] === 'assistant' ? $data['permissions'] : null,
        ]);

        if (! empty($data['password'])) {
            PortalCredentials::applyPassword($user, $data['password']);
        }

        $user->save();

        return redirect()
            ->route('settings.users.edit', $user)
            ->with('status', 'Staff account updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->assertCanManageStaff();
        $this->assertStaffAccount($user);

        if ($user->id === auth()->id()) {
            return back()->withErrors(['delete' => 'You cannot delete your own account while signed in.']);
        }

        if ($user->isAdmin() && ! $this->anotherAdminExists($user->id)) {
            return back()->withErrors(['delete' => 'At least one administrator account must remain.']);
        }

        $user->delete();

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'Staff account removed.');
    }

    /**
     * @return array{name: string, email: ?string, role: string, password: ?string, permissions: list<string>}
     */
    private function validatedStaff(Request $request, ?User $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'role' => ['required', 'in:admin,assistant'],
            'password' => [$existing === null ? 'nullable' : 'nullable', 'string', 'min:8', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(StaffPermissions::assignableKeys())],
        ]);

        $email = trim((string) ($data['email'] ?? ''));

        return [
            'name' => $data['name'],
            'email' => $email === '' ? null : $email,
            'role' => $data['role'],
            'password' => $data['password'] ?? null,
            'permissions' => StaffPermissions::normalizeSubmitted($data['permissions'] ?? null),
        ];
    }

    private function resolvePlainPassword(?string $plain): string
    {
        if ($plain !== null && $plain !== '') {
            return $plain;
        }

        return Str::password(12, symbols: false);
    }

    private function anotherAdminExists(int $exceptId): bool
    {
        return User::query()
            ->where('role', 'admin')
            ->where('id', '!=', $exceptId)
            ->exists();
    }

    private function assertCanManageStaff(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    private function assertStaffAccount(User $user): void
    {
        abort_unless($user->isStaff(), 404);
    }
}
