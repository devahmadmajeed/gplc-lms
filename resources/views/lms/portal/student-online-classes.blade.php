@extends('layouts.app')
@section('title', 'Online classes — '.config('app.name'))
@section('heading', 'Online classes')
@section('content')
    @include('lms.partials.flash-alerts')

    @if ($classes->isEmpty())
        <x-lms.data-shell title="No upcoming classes">
        </x-lms.data-shell>
    @else
        <div class="space-y-4">
            @foreach ($classes as $class)
                <article class="rounded-2xl border border-border bg-surface p-5 shadow-card">
                    <div class="flex flex-col items-stretch justify-between gap-4 sm:flex-row sm:items-start">
                        <div class="min-w-0">
                            <p class="break-words text-lg font-bold text-ink">{{ $class->title }}</p>
                            @if ($class->notes)
                            @endif
                        </div>
                        <a
                            href="{{ $class->zoom_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-card hover:bg-accent-hover sm:w-auto"
                        >
                            <x-icons name="link" class="h-4 w-4" />
                            Join meeting
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
