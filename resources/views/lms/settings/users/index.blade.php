@extends('layouts.app')
@section('title', 'Staff users — '.config('app.name'))
@section('heading', 'Staff users')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    @include('lms.partials.flash-alerts')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('settings.users.create') }}" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add staff user</a>
    </div>

    <x-lms.data-shell title="Administrators & assistants">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-4">Name</th>
                        <th class="pb-2 pr-4">Role</th>
                        <th class="pb-2 pr-4">Email</th>
                        <th class="pb-2 pr-4">Portal password</th>
                        <th class="pb-2 pr-4">Permissions</th>
                        <th class="pb-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staffUsers as $staff)
                        <tr class="border-b border-border/70">
                            <td class="py-2.5 pr-4 font-medium text-ink">{{ $staff->name }}</td>
                            <td class="py-2.5 pr-4 capitalize text-ink-muted">{{ $staff->role }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs text-ink-muted">{{ $staff->email ?: '—' }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs text-ink">
                                @if (filled($staff->portal_password))
                                    {{ $staff->portal_password }}
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-4 text-xs text-ink-muted">
                                @if ($staff->isAdmin())
                                    <span class="font-medium text-ink">Full access</span>
                                @else
                                    @php $perms = $staff->permissions ?? []; @endphp
                                    @if ($perms === [])
                                        <span class="text-amber-800">None set</span>
                                    @else
                                        {{ collect($perms)->map(fn ($k) => $permissionLabels[$k] ?? $k)->join(', ') }}
                                    @endif
                                @endif
                            </td>
                            <td class="py-2.5 text-right">
                                <a href="{{ route('settings.users.edit', $staff) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-muted">No staff accounts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
