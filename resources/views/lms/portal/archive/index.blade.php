@extends('layouts.app')
@section('title', 'Archive — '.config('app.name'))
@section('heading', 'Archive')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6">
            <p class="text-sm text-ink-muted">Previous semesters only. Your current class stays under Courses, Assignments, and Quizzes.</p>
        </div>

        @if ($cards === [])
            <x-lms.data-shell title="Archived semesters">
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                    No archived semesters yet.
                </p>
            </x-lms.data-shell>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($cards as $card)
                    <a
                        href="{{ route('student.archive.semester', $card['enrollment_id']) }}"
                        class="group flex flex-col rounded-2xl border border-border bg-surface p-5 shadow-card transition hover:border-accent/40 hover:shadow-md"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-base font-semibold text-ink group-hover:text-accent">{{ $card['heading'] }}</h3>
                            <span class="shrink-0 rounded-md bg-surface-muted px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Archived</span>
                        </div>
                        <p class="mt-2 text-sm text-ink-muted">
                            {{ $card['subject_count'] }} {{ $card['subject_count'] === 1 ? 'subject' : 'subjects' }}
                        </p>
                        @if ($card['left_on'])
                            <p class="mt-auto pt-4 text-xs text-ink-muted">Left {{ \Illuminate\Support\Carbon::parse($card['left_on'])->format('M j, Y') }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    @endif
@endsection
