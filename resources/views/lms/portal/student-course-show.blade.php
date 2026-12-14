@extends('layouts.app')
@section('title', $subject->name.' — '.config('app.name'))
@section('heading', $subject->name)
@section('container_class', 'max-w-[95rem]')
@section('content')
    <style>
        .student-course-toggle summary::-webkit-details-marker {
            display: none;
        }
        .student-course-toggle > summary {
            list-style: none;
        }
        .student-course-chevron {
            transition: transform 0.18s ease;
        }
        .student-course-toggle[open] > summary .student-course-chevron {
            transform: rotate(90deg);
        }
    </style>
    @include('lms.partials.flash-alerts')
    <div class="mb-5">
        <a href="{{ route('student.courses') }}" class="text-sm font-semibold text-accent">← All courses</a>
    </div>

    <div class="space-y-3">
        @if ($outlineFilesVisible)
            <details class="student-course-toggle overflow-hidden rounded-2xl border border-border bg-surface shadow-card" open>
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-indigo-700 to-violet-700 px-4 py-3 text-sm font-semibold text-white sm:gap-3">
                    <span class="flex items-center gap-2">
                        <svg class="student-course-chevron h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                        Course outline
                    </span>
                    <span class="text-xs font-medium text-white/90">{{ $outlineFiles->count() + (filled($outline?->book_pdf_path) ? 1 : 0) }} {{ Str::plural('file', $outlineFiles->count() + (filled($outline?->book_pdf_path) ? 1 : 0)) }}</span>
                </summary>
                <div class="border-t border-border px-4 py-4">
                    @include('lms.portal.partials.student-outline-files', [
                        'attachments' => $outlineFiles,
                        'bookPdfPath' => $outline?->book_pdf_path,
                        'bookTitle' => $outline?->book_title,
                        'bookOutline' => $outline,
                    ])
                </div>
            </details>
        @endif

        <details class="student-course-toggle overflow-hidden rounded-2xl border border-border bg-surface shadow-card" @if (! $outlineFilesVisible) open @endif>
            <summary class="flex cursor-pointer items-center justify-between gap-3 bg-surface-muted/60 px-4 py-3 text-sm font-semibold text-ink">
                <span class="flex items-center gap-2">
                    <svg class="student-course-chevron h-4 w-4 shrink-0 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    Syllabus breakdown
                </span>
                @php
                    $topicCount = collect($outlines ?? ($outline ? collect([$outline]) : collect()))
                        ->sum(fn ($o) => $o->topics->count());
                @endphp
                <span class="text-xs font-medium text-ink-muted">{{ $topicCount > 0 ? $topicCount.' topics' : 'No topics yet' }}</span>
            </summary>
            <div class="border-t border-border px-4 py-4 space-y-6">
                @forelse (($outlines ?? ($outline ? collect([$outline]) : collect())) as $teacherOutline)
                    <div>
                        @if (($outlines ?? collect())->count() > 1)
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                {{ $teacherOutline->teacher?->name ?? 'Teacher' }}
                            </p>
                        @endif
                        @include('lms.portal.partials.student-weekly-outline', ['outline' => $teacherOutline])
                    </div>
                @empty
                    @include('lms.portal.partials.student-weekly-outline', ['outline' => null])
                @endforelse
            </div>
        </details>

        <details class="student-course-toggle overflow-hidden rounded-2xl border border-border bg-surface shadow-card" @if ($errors->any()) open @endif>
            <summary class="flex cursor-pointer items-center justify-between gap-3 bg-surface-muted/60 px-4 py-3 text-sm font-semibold text-ink">
                <span class="flex items-center gap-2">
                    <svg class="student-course-chevron h-4 w-4 shrink-0 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    Assignments
                </span>
                <span class="text-xs font-medium text-ink-muted">{{ $assignments->count() }} {{ Str::plural('assignment', $assignments->count()) }}</span>
            </summary>
            <div class="border-t border-border px-4 py-4">
            @if ($assignments->isEmpty())
                <p class="text-sm text-ink-muted">No assignments for this subject.</p>
            @else
                <div class="space-y-4">
                    @foreach ($assignments as $assignment)
                        @include('lms.portal.partials.student-assignment-item', [
                            'assignment' => $assignment,
                            'submission' => $assignmentSubmissions->get((int) $assignment->id),
                            'returnForm' => null,
                            'hideSubjectLine' => true,
                        ])
                    @endforeach
                </div>
            @endif
            </div>
        </details>

        <details class="student-course-toggle overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
            <summary class="flex cursor-pointer items-center justify-between gap-3 bg-surface-muted/60 px-4 py-3 text-sm font-semibold text-ink">
                <span class="flex items-center gap-2">
                    <svg class="student-course-chevron h-4 w-4 shrink-0 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    Quizzes
                </span>
                <span class="text-xs font-medium text-ink-muted">{{ $quizzes->count() }} {{ Str::plural('quiz', $quizzes->count()) }}</span>
            </summary>
            <div class="border-t border-border px-4 py-4">
            @if ($quizzes->isEmpty())
                <p class="text-sm text-ink-muted">No quizzes for this subject.</p>
            @else
                <div class="space-y-4">
                    @foreach ($quizzes as $quiz)
                        @include('lms.portal.partials.student-quiz-item', [
                            'quiz' => $quiz,
                            'submission' => $quizSubmissions->get((int) $quiz->id),
                            'returnForm' => null,
                            'hideSubjectLine' => true,
                        ])
                    @endforeach
                </div>
            @endif
            </div>
        </details>
    </div>
@endsection
