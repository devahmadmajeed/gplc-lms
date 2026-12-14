@php
    $user = $user ?? null;
@endphp
<label class="block">
    <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Name (login)</span>
    <input type="text" name="name" value="{{ old('name', $user?->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" autocomplete="name">
    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</label>
<label class="block">
    <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Email (optional)</span>
    <input type="email" name="email" value="{{ old('email', $user?->email) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" autocomplete="email">
    @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</label>
