@extends('layouts.app')
@section('title', 'Change password — '.config('app.name'))
@section('heading', 'Change password')
@section('container_class', 'max-w-3xl')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('teacher.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a></div>

    <x-lms.data-shell title="Portal password">
        <form method="post" action="{{ route('teacher.change-password.update') }}" class="grid max-w-lg gap-4">
            @csrf
            @method('PUT')
            <x-lms.password-input name="current_password" label="Current password" required autocomplete="current-password" />
            <x-lms.password-input name="password" label="New password" required autocomplete="new-password">
            </x-lms.password-input>

            <div class="flex flex-wrap gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-accent-hover">Save password</button>
                <a href="{{ route('teacher.dashboard') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-surface-muted">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
