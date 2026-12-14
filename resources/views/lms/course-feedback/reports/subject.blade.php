@extends('layouts.app')
@section('title', 'Course feedback — subject report — '.config('app.name'))
@section('heading', 'Subject feedback report')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('course-feedback.assignments.index') }}" class="font-semibold text-accent hover:text-accent-hover">← Assignments</a>
        <a href="{{ route('course-feedback.reports.teacher') }}" class="font-semibold text-accent hover:text-accent-hover">Teacher report</a>
    </div>

    <x-lms.data-shell title="Filters">
        <form method="get" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester assignment</span>
                <select name="assignment_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">Choose…</option>
                    @foreach ($assignments as $assignment)
                        <option value="{{ $assignment->id }}" @selected($assignmentId === (int) $assignment->id)>
                            {{ $assignment->displayTitle() }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Subject <span class="font-normal normal-case">(optional)</span></span>
                <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">All subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected($subjectId === (int) $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end">
                <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Show report</button>
            </div>
        </form>
    </x-lms.data-shell>

    @if ($report)
        <div class="mt-6">
            @include('lms.course-feedback.reports.partials.results', [
                'report' => $report,
                'scale' => $scale,
                'chartColors' => $chartColors,
                'title' => 'Subject-wise results',
            ])
        </div>
    @else
        <p class="mt-6 text-sm text-ink-muted">Choose a semester assignment to view results.</p>
    @endif
@endsection
