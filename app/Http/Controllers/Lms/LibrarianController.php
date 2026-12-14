<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\User;
use App\Support\PortalCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibrarianController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $query = User::query()->where('role', 'librarian');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($w) use ($like): void {
                $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $librarians = $query
            ->orderBy('name')
            ->orderBy('email')
            ->paginate(30)
            ->withQueryString();

        return view('lms.librarians.index', compact('librarians', 'q'));
    }

    public function create(): View
    {
        return view('lms.librarians.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $plain = $data['password'] ?? null;
        if ($plain === null || $plain === '') {
            $plain = Str::password(12, symbols: false);
        }

        $librarian = new User([
            'name' => $data['name'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'role' => 'librarian',
        ]);
        PortalCredentials::applyPassword($librarian, $plain);
        $librarian->save();

        return redirect()
            ->route('librarians.index')
            ->with('new_librarian_credentials', [
                'name' => $data['name'],
                'password' => $plain,
            ])
            ->with('status', 'Librarian account created. Sign-in uses the staff (admin) portal with name + password.');
    }

    public function edit(User $user): View
    {
        $this->assertLibrarianUser($user);

        return view('lms.librarians.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->assertLibrarianUser($user);
        $data = $this->validated($request, $user);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
        ]);
        $user->save();

        if (! empty($data['password'])) {
            PortalCredentials::savePassword($user, $data['password']);
        }

        return redirect()
            ->route('librarians.index')
            ->with('status', 'Librarian updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->assertLibrarianUser($user);
        $user->delete();

        return redirect()
            ->route('librarians.index')
            ->with('status', 'Librarian removed.');
    }

    public function accountsUpdate(Request $request, User $user): RedirectResponse
    {
        $this->assertLibrarianUser($user);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:128'],
        ]);

        PortalCredentials::savePassword($user, $data['password']);

        return redirect()
            ->route('librarians.index', $request->only('q'))
            ->with('status', 'Password updated.');
    }

    /**
     * @return array{name: string, email: string, password?: string|null}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [$user ? 'nullable' : 'nullable', 'string', 'min:6', 'max:128'],
        ]);

        $data['email'] = trim((string) ($data['email'] ?? ''));
        $data['name'] = trim($data['name']);

        return $data;
    }

    private function assertLibrarianUser(User $user): void
    {
        abort_unless($user->isLibrarian(), 404);
    }
}
