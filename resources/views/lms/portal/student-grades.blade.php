@extends('layouts.app')
@section('title', 'My grades — '.config('app.name'))
@section('heading', 'Grades')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <a
            href="{{ route('student.grades.print') }}"
            target="_blank"
            rel="noopener"
            class="group mb-8 block rounded-2xl border border-border bg-gradient-to-r from-violet-50 via-surface to-sky-50 p-6 shadow-card transition hover:border-accent hover:shadow-float sm:p-8"
        >
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-violet-700">Report card</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-ink group-hover:text-accent">{{ $student->full_name }}</h2>
                    <p class="mt-2 text-xs font-semibold text-accent">Click to print report card →</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-xl border border-border bg-white/80 px-4 py-2 text-sm font-semibold text-ink shadow-sm">
                    <x-icons name="document" class="h-4 w-4 text-accent" />
                    Print
                </span>
            </div>
        </a>

        <div class="space-y-10">
            @foreach ($gradesBySubject as $block)
                <x-lms.data-shell :title="$block->name">
                    <div class="grid gap-8 lg:grid-cols-2">
                        <div>
                            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">Assignments</h3>
                            @include('lms.portal.partials.student-grades-task-table', [
                                'rows' => $block->assignment_rows,
                                'taskLabel' => 'Task',
                            ])
                        </div>
                        <div>
                            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">Quizzes</h3>
                            @include('lms.portal.partials.student-grades-task-table', [
                                'rows' => $block->quiz_rows,
                                'taskLabel' => 'Quiz',
                            ])
                        </div>
                    </div>
                </x-lms.data-shell>
            @endforeach

            <x-lms.data-shell title="Scheduled exams (class)">
                @if ($examMarks->isEmpty())
                    <p class="text-sm text-ink-muted">No exam marks recorded for your class yet.</p>
                @else
                    <div class="lms-bordered-table-wrap overflow-hidden rounded-xl border border-border">
                        <table class="lms-bordered-table !min-w-0 w-full table-fixed">
                            <colgroup>
                                <col class="w-1/2">
                                <col class="w-1/2">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Exam</th>
                                    <th class="text-right">Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($examMarks as $mark)
                                    @php
                                        $score = $mark->score !== null ? number_format((float) $mark->score, 0) : '—';
                                        $max = $mark->examSchedule?->max_marks !== null ? number_format((float) $mark->examSchedule->max_marks, 0) : null;
                                        $scoreDisplay = $max !== null && $score !== '—' ? "{$score} / {$max}" : $score;
                                    @endphp
                                    <tr>
                                        <td class="!text-base !font-semibold !text-ink">
                                            {{ $mark->examSchedule?->title ?? '—' }}
                                            @if ($mark->examSchedule?->examType?->name || $mark->examSchedule?->exam_on)
                                                <span class="mt-1 block text-sm font-medium text-ink-muted">
                                                    {{ collect([$mark->examSchedule?->examType?->name, $mark->examSchedule?->exam_on?->displayDate()])->filter()->implode(' · ') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="!text-right !text-base !font-bold tabular-nums !text-ink">{{ $scoreDisplay }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-lms.data-shell>
        </div>
    @endif
@endsection
