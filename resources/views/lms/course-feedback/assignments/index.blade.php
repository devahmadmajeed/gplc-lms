@extends('layouts.app')
@section('title', 'Assign course feedback — '.config('app.name'))
@section('heading', 'Course feedback')
@section('content')
    @include('lms.partials.flash-alerts')
    @if (session('error'))
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
    @endif

    @include('lms.partials.toolbar', [
        'title' => 'Semester assignments',
        'primaryHref' => route('course-feedback.assignments.create'),
        'primaryLabel' => 'Assign to semester',
    ])

    <div class="mb-4 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('course-feedback.questions.index') }}" class="font-semibold text-accent hover:text-accent-hover">Questions</a>
        <span class="text-ink-muted">·</span>
        <a href="{{ route('course-feedback.reports.index') }}" class="font-semibold text-accent hover:text-accent-hover">Feedback Report</a>
    </div>

    @if ($questionCount === 0)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Add active questions first, then assign feedback to a semester.
            <a href="{{ route('course-feedback.questions.create') }}" class="font-semibold underline">Add question</a>
        </div>
    @endif

    <x-lms.data-shell title="Assigned semesters">
        <p class="mb-4 text-sm text-ink-muted">Feedback is assigned by academic year + semester (I, II, …), not by section. All students in that semester can fill feedback for their courses.</p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Semester</th>
                        <th class="pb-3 pr-4">Status</th>
                        <th class="pb-3 pr-4">Responses</th>
                        <th class="pb-3 pr-4">Expires</th>
                        <th class="pb-3 pr-4">Assigned</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td class="py-3 pr-4 font-medium text-ink">{{ $assignment->displayTitle() }}</td>
                            <td class="py-3 pr-4">
                                @if ($assignment->is_open)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Open</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Closed</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 tabular-nums text-ink-muted">{{ $assignment->submissions_count }}</td>
                            <td class="py-3 pr-4 tabular-nums text-ink-muted">{{ $assignment->expires_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="py-3 pr-4 tabular-nums text-ink-muted">{{ $assignment->assigned_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="py-3 text-right space-x-3">
                                <form method="post" action="{{ route('course-feedback.assignments.toggle', $assignment) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="font-semibold text-accent hover:text-accent-hover">
                                        {{ $assignment->is_open ? 'Close' : 'Open' }}
                                    </button>
                                </form>
                                <form method="post" action="{{ route('course-feedback.assignments.destroy', $assignment) }}" class="inline" onsubmit="return confirm('Remove this assignment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-ink-muted">No semester assignments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
