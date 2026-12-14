@php
    $isEdit = $staffUser !== null;
    $selectedRole = old('role', $staffUser?->role ?? 'assistant');
    $selectedPermissions = old('permissions', $staffUser?->permissions ?? []);
@endphp

<form
    method="post"
    action="{{ $isEdit ? route('settings.users.update', $staffUser) : route('settings.users.store') }}"
    class="grid max-w-2xl gap-4"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Full name (used to sign in)</span>
        <input name="name" value="{{ old('name', $staffUser?->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </label>

    <label class="block">
        <input type="email" name="email" value="{{ old('email', $staffUser?->email) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Role</span>
        <select name="role" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            <option value="admin">Administrator — full access</option>
            <option value="assistant">Assistant — selected modules only</option>
        </select>
    </label>

    <label class="block">
        <input type="text" name="password" autocomplete="new-password" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Auto-generate if blank">
    </label>

    @if ($isEdit && filled($staffUser?->portal_password))
        <p class="rounded-lg border border-emerald-200 bg-emerald-50/60 px-3 py-2 text-sm text-emerald-950">
            Current portal password: <span class="font-mono font-semibold">{{ $staffUser->portal_password }}</span>
        </p>
    @endif

    <fieldset class="rounded-xl border border-border bg-surface-muted/30 p-4">
        <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-ink-muted">Module permissions (assistant only)</legend>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($permissionLabels as $key => $label)
                <label class="flex items-start gap-2 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="{{ $key }}"
                        @checked(in_array($key, $selectedPermissions, true))
                        class="mt-0.5 rounded border-border text-accent"
                    >
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="flex flex-wrap gap-3 border-t border-border pt-4">
        <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">{{ $isEdit ? 'Save changes' : 'Create account' }}</button>
        <a href="{{ route('settings.users.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
    </div>
</form>
