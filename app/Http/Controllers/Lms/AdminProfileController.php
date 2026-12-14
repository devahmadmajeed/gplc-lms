<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PortalCredentials;
use App\Support\StoredPublicPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function edit(): View
    {
        $this->assertStaff();

        /** @var User $user */
        $user = auth()->user();

        return view('lms.admin-profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $this->assertStaff();

        /** @var User $user */
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $picturePath = $user->picture_path;
        if ($request->boolean('remove_photo')) {
            if ($user->picture_path) {
                StoredPublicPath::delete($user->picture_path);
            }
            $picturePath = null;
        } elseif ($request->hasFile('photo')) {
            if ($user->picture_path) {
                StoredPublicPath::delete($user->picture_path);
            }
            $picturePath = StoredPublicPath::store($request->file('photo'), 'admins/photos');
        }

        $email = trim((string) ($data['email'] ?? ''));

        $updates = [
            'name' => $data['name'],
            'email' => $email === '' ? null : $email,
            'picture_path' => $picturePath,
        ];
        $user->fill($updates);
        if (! empty($data['password'])) {
            PortalCredentials::applyPassword($user, $data['password']);
        }
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }

    private function assertStaff(): void
    {
        abort_unless(auth()->user()?->isStaff(), 403);
    }
}
