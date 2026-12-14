@extends('layouts.app')
@section('title', 'Updates hub — '.config('app.name'))
@section('heading', 'Updates hub')
@section('content')
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach (['News', 'Events', 'Complaints', 'Lectures', 'Zoom'] as $tab)
            <button type="button" class="rounded-full border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink-muted shadow-sm transition hover:border-accent/30 hover:text-accent {{ $loop->first ? 'border-accent/40 bg-accent-soft text-accent' : '' }}">
                {{ $tab }}
            </button>
        @endforeach
    </div>
    <x-lms.data-shell title="Feed">
        <ul class="divide-y divide-border">
            @foreach (range(1, 3) as $i)
                <li class="flex gap-4 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-muted text-xs font-bold text-ink-muted">Apr</span>
                    <div>
                        <p class="font-semibold text-ink">Headline placeholder {{ $i }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-lms.data-shell>
@endsection
