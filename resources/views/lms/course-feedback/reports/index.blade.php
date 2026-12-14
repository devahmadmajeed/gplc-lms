@extends('layouts.app')
@section('title', 'Feedback report — '.config('app.name'))
@section('heading', 'Feedback Report')
@section('container_class', 'max-w-[96rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Semester feedback report">
        <div
            x-data="{
                choice: @js($choice ?: 'all'),
                printBase: @js($assignment ? route('course-feedback.reports.print', array_filter([
                    'assignment_id' => $assignment->id,
                    'subject_id' => $subjectId,
                    'teacher_user_id' => $teacherId,
                ])) : null),
                pick(value) { this.choice = value; },
                printUrl() {
                    if (! this.printBase) return '#';
                    if (! this.choice || this.choice === 'all') return this.printBase;
                    const sep = this.printBase.includes('?') ? '&' : '?';
                    return `${this.printBase}${sep}choice=${encodeURIComponent(this.choice)}`;
                },
            }"
        >
            <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:gap-4">
                <form method="get" action="{{ route('course-feedback.reports.index') }}" class="grid min-w-0 flex-1 grid-cols-1 gap-3 {{ $showTeacherFilter ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester</span>
                        <select name="assignment_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" onchange="this.form.submit()">
                            <option value="">— Select semester —</option>
                            @foreach ($assignments as $row)
                                <option value="{{ $row->id }}" @selected($assignmentId === (int) $row->id)>{{ $row->displayTitle() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Subject</span>
                        <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" onchange="this.form.submit()">
                            <option value="">All subjects</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected($subjectId === (int) $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($showTeacherFilter)
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Teacher</span>
                            <select name="teacher_user_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" onchange="this.form.submit()">
                                <option value="">All teachers</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected($teacherId === (int) $teacher->id)>{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </form>

                <div class="flex flex-wrap items-center gap-2 lg:pb-0.5">
                    @if ($assignment)
                        <a
                            :href="printUrl()"
                            target="_blank"
                            class="inline-flex items-center gap-2 rounded-xl bg-accent px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                        >
                            <x-icons name="printer" class="h-4 w-4 shrink-0" />
                            <span>Full Report</span>
                        </a>
                    @else
                        <span class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-accent/40 px-3.5 py-2.5 text-sm font-semibold text-white" title="Select a semester first">
                            <x-icons name="printer" class="h-4 w-4 shrink-0" />
                            <span>Full Report</span>
                        </span>
                    @endif
                </div>
            </div>

            @if ($assignment && $report)
                <div class="space-y-5 border-t border-border pt-5">
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ $assignment->displayTitle() }}</p>
                        <p class="text-sm text-ink-muted">
                            Course responses: <span class="font-semibold text-ink">{{ $report['submission_count'] }}</span>
                        </p>
                    </div>

                    @if ($report['subjects']->isEmpty())
                        <p class="text-sm text-ink-muted">No responses for this filter yet.</p>
                    @else
                        <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            <button
                                type="button"
                                class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                                :class="choice === 'all' ? 'bg-slate-800 text-white ring-2 ring-slate-800/30' : 'bg-slate-100 text-slate-800 hover:bg-slate-200'"
                                @click="pick('all')"
                            >All ({{ $choiceCounts['all'] }})</button>
                            @foreach ($scale as $code => $label)
                                <button
                                    type="button"
                                    class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                                    :class="choice === '{{ $code }}' ? 'text-white ring-2 ring-black/10' : ''"
                                    :style="choice === '{{ $code }}'
                                        ? 'background: {{ $chartColors[$code] }}'
                                        : 'background: {{ $chartColors[$code] }}22; color: {{ $chartColors[$code] }}'"
                                    @click="pick('{{ $code }}')"
                                    title="{{ $label }}"
                                >{{ $code }}: {{ $label }} ({{ $choiceCounts[$code] ?? 0 }})</button>
                            @endforeach
                        </div>

                        <div class="space-y-10">
                            @foreach ($report['subjects'] as $subjectReport)
                                @php
                                    $allSubjectDetails = $detailsBySubject
                                        ->get($subjectReport->subject_id, collect())
                                        ->values();
                                @endphp
                                <section class="space-y-4 rounded-2xl border border-border p-4 sm:p-5">
                                    <div>
                                        <h2 class="text-base font-semibold text-ink">{{ $subjectReport->subject_name }}</h2>
                                        <p class="text-xs text-ink-muted">
                                            Course responses: <span class="font-semibold text-ink">{{ $subjectReport->submission_count }}</span>
                                        </p>
                                    </div>

                                    @include('lms.course-feedback.reports.partials.summary-table', [
                                        'title' => 'Summary — '.$subjectReport->subject_name,
                                        'summary' => $subjectReport->summary,
                                        'total' => $subjectReport->summary_total,
                                        'scale' => $scale,
                                        'colors' => $chartColors,
                                    ])

                                    <div x-show="choice === 'all'" class="space-y-2">
                                        <h3 class="text-sm font-semibold text-ink">Student responses — {{ $subjectReport->subject_name }}</h3>
                                        @include('lms.course-feedback.reports.partials.detail-table', [
                                            'rows' => $allSubjectDetails,
                                            'showQuestion' => true,
                                            'showChoice' => true,
                                            'scale' => $scale,
                                            'colors' => $chartColors,
                                        ])
                                    </div>
                                    @foreach ($scale as $code => $label)
                                        <div x-show="choice === '{{ $code }}'" x-cloak class="space-y-2">
                                            <h3 class="text-sm font-semibold text-ink">Student responses — {{ $subjectReport->subject_name }} ({{ $label }})</h3>
                                            @include('lms.course-feedback.reports.partials.detail-table', [
                                                'rows' => $allSubjectDetails->where('choice', $code)->values(),
                                                'showQuestion' => true,
                                                'showChoice' => true,
                                                'scale' => $scale,
                                                'colors' => $chartColors,
                                            ])
                                        </div>
                                    @endforeach
                                </section>
                            @endforeach
                        </div>
                    @endif
                </div>
            @elseif ($assignment)
                <p class="border-t border-border pt-5 text-sm text-ink-muted">No responses for this filter yet.</p>
            @else
                <p class="border-t border-border pt-5 text-sm text-ink-muted">Select a semester assignment to view the report.</p>
            @endif
        </div>
    </x-lms.data-shell>
@endsection
