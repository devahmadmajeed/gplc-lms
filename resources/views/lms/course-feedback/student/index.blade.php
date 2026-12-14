@extends('layouts.app')
@section('title', 'Course feedback — '.config('app.name'))
@section('heading', 'Feedback')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @elseif (! $assignment)
        <x-lms.data-shell title="Feedback">
            <p class="text-sm text-ink-muted">No feedback assigned.</p>
        </x-lms.data-shell>
    @else
        <x-lms.data-shell title="{{ $assignment->displayTitle() }}">
            <p class="mb-4 text-sm text-ink-muted">Submit feedback once per teacher for each course. Dual-teacher courses appear twice. Answers: A Strongly Agree → E Strongly Disagree.</p>
            <ul class="divide-y divide-border/80">
                @forelse ($courses as $course)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-ink">{{ $course->subject_name }}</p>
                            <p class="text-xs text-ink-muted">Teacher: {{ $course->teacher_name }}</p>
                        </div>
                        @if ($course->submitted)
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Submitted</span>
                        @else
                            <a
                                href="{{ route('student.feedback.create', [$course->subject_id, $course->teacher_user_id]) }}"
                                class="rounded-xl bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                            >Give feedback</a>
                        @endif
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-ink-muted">No courses with assigned teachers in your section.</li>
                @endforelse
            </ul>
        </x-lms.data-shell>
    @endif
@endsection
