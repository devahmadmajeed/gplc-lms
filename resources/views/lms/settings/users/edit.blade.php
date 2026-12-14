@extends('layouts.app')
@section('title', 'Edit staff user — '.$staffUser->name.' — '.config('app.name'))
@section('heading', 'Edit staff user')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    @include('lms.partials.flash-alerts')

    @if (session('new_staff_credentials'))
        @php $c = session('new_staff_credentials'); @endphp
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <p class="font-semibold">Sign-in details</p>
            <p class="mt-1"><span class="font-medium">Name:</span> <span class="font-mono">{{ $c['name'] ?? '' }}</span></p>
            <p><span class="font-medium">Password:</span> <span class="font-mono">{{ $c['password'] ?? '' }}</span></p>
            <p class="mt-1 text-xs">Staff sign in at the administrator login page with name + password.</p>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('settings.users.index') }}" class="text-sm font-semibold text-accent">← Staff users</a>
        @if ($staffUser->id !== auth()->id())
            <form method="post" action="{{ route('settings.users.destroy', $staffUser) }}" onsubmit="return confirm('Remove this staff account permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-red-300 bg-red-50 px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-100">Delete account</button>
            </form>
        @endif
    </div>

    <x-lms.data-shell title="Account details">
        @include('lms.settings.users.partials.form', [
            'staffUser' => $staffUser,
            'permissionLabels' => $permissionLabels,
        ])
    </x-lms.data-shell>
@endsection
