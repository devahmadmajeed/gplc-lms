@extends('layouts.app')
@section('title', 'Edit librarian — '.config('app.name'))
@section('heading', 'Edit librarian')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('librarians.index') }}" class="text-sm font-semibold text-accent">← Librarians</a></div>

    <x-lms.data-shell title="{{ $user->name }}">
        <form method="post" action="{{ route('librarians.update', $user) }}" class="grid max-w-xl gap-4">
            @csrf
            @method('PUT')
            @include('lms.librarians.partials.form-fields')
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">New password</span>
                <input type="text" name="password" autocomplete="new-password" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Leave blank to keep current">
            </label>
            <button type="submit" class="w-fit rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save changes</button>
        </form>
    </x-lms.data-shell>
@endsection
