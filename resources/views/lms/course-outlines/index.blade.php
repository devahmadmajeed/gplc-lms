@extends('layouts.app')
@section('title', 'Syllabus breakdown — '.config('app.name'))
@section('heading', 'Syllabus breakdown')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ staff_route('course-outlines.create') }}" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white">Create syllabus</a>
    </div>
    <div class="lms-teacher-table-card rounded-2xl border border-border bg-surface shadow-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-sm">
                <thead class="bg-gradient-to-r from-sky-50 via-fuchsia-50 to-emerald-50 text-xs uppercase tracking-wider text-slate-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-violet-700">Class section</th>
                        <th class="px-4 py-3 text-left text-emerald-700">Subject</th>
                        <th class="px-4 py-3 text-left text-fuchsia-700">Teacher</th>
                        <th class="px-4 py-3 text-right text-sky-700">Topics</th>
                        <th class="px-4 py-3 text-right text-emerald-700">Completed</th>
                        <th class="px-4 py-3 text-right text-amber-700">Incomplete</th>
                        <th class="px-4 py-3 text-right text-indigo-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($outlines as $outline)
                        @php
                            $topics = $outline->contentOutline()->topics;
                            $completedCount = $topics->where('completion_status', \App\Models\CourseOutlineTopic::STATUS_COMPLETED)->count();
                            $incompleteCount = $topics->where('completion_status', \App\Models\CourseOutlineTopic::STATUS_INCOMPLETE)->count();
                        @endphp
                        <tr>
                            <td class="px-4 py-3">{{ $outline->batch?->displayLabel() ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium text-ink">{{ $outline->subject->name }}</td>
                            <td class="px-4 py-3 text-ink-muted">{{ $outline->teacher?->name ?? 'Not linked' }}</td>
                            <td class="px-4 py-3 text-right">{{ $topics->count() }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">{{ $completedCount }}</td>
                            <td class="px-4 py-3 text-right text-amber-700">{{ $incompleteCount }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ staff_route('course-outlines.edit', $outline) }}" class="text-sm font-semibold text-accent">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-ink-muted">No syllabus breakdowns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $outlines->links() }}</div>
@endsection
