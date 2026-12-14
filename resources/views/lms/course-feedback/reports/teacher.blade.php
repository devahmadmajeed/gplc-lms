@extends('layouts.app')
@section('title', 'Course feedback — teacher report — '.config('app.name'))
@section('heading', 'Teacher feedback report')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('course-feedback.assignments.index') }}" class="font-semibold text-accent hover:text-accent-hover">← Assignments</a>
        <a href="{{ route('course-feedback.reports.subject') }}" class="font-semibold text-accent hover:text-accent-hover">Subject report</a>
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
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Teacher</span>
                <select name="teacher_user_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">Choose teacher…</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($teacherId === (int) $teacher->id)>{{ $teacher->name }}</option>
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
                'title' => 'Teacher-wise results',
            ])
        </div>
    @endif
@endsection
