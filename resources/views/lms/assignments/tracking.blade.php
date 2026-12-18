@extends('layouts.app')
@php $isQuizTracking = request()->routeIs('quizzes.tracking'); @endphp
@section('title', ($isQuizTracking ? 'Quiz tracking' : 'Assignments & quizzes tracking').' — '.config('app.name'))
@section('heading', $isQuizTracking ? 'Quiz tracking' : 'Assignments & quizzes tracking')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ staff_route('assignments.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← All assignments</a>
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <a href="{{ staff_route('quizzes.index') }}" class="font-semibold text-ink-muted hover:text-accent">All quizzes</a>
            @if ($isQuizTracking)
                <a href="{{ staff_route('assignments.tracking', request()->query()) }}" class="font-semibold text-accent hover:text-accent-hover">Assignment tracking</a>
            @else
                <a href="{{ staff_route('quizzes.tracking', request()->query()) }}" class="font-semibold text-accent hover:text-accent-hover">Quiz tracking</a>
            @endif
        </div>
    </div>

    <x-lms.data-shell title="Scope">
        @if ($years->isEmpty())
        @else
        <form method="get" action="{{ url()->current() }}" class="grid gap-4 md:grid-cols-12 md:items-end">
            <label class="md:col-span-3">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Annual year</span>
                <select name="academic_year_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm" required>
                    @foreach ($years as $y)
                        <option value="{{ $y->id }}" @selected((int) $y->id === (int) $academicYearId)>{{ $y->title }}@if ($y->is_current) (current)@endif</option>
                    @endforeach
                </select>
            </label>
            <label class="md:col-span-3">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Semester</span>
                <select name="academic_level_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm">
                    <option value="">All semesters / levels</option>
                    @foreach ($levels as $lvl)
                        <option value="{{ $lvl->id }}" @selected($academicLevelId !== null && (int) $lvl->id === (int) $academicLevelId)>{{ \App\Support\SemesterLabel::romanizeSemesterInText($lvl->name) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="md:col-span-4">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Subject</span>
                <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm" @disabled($subjects->isEmpty())>
                    <option value="">All subjects in scope</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" @selected($subjectId !== null && (int) $sub->id === (int) $subjectId)>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="w-full rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">Apply</button>
            </div>
        </form>
        @unless ($hasBatchScope)
            <p class="mt-4 text-sm text-amber-950">No class sections (batches) exist for this annual year@if ($academicLevelId !== null) and semester@endif. Create or assign batches under Academic setup first.</p>
        @endunless
        @endif
    </x-lms.data-shell>

    @if ($years->isNotEmpty() && $hasBatchScope)
        <div class="mt-8 space-y-10">
            <section id="assignment-tracking" class="scroll-mt-24">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-base font-semibold text-ink">Assignments</h2>
                    <span class="text-sm text-ink-muted">{{ $assignments->count() }} {{ Str::plural('item', $assignments->count()) }}</span>
                </div>
                @forelse ($assignments as $assignment)
                    <article class="mb-6 overflow-hidden rounded-2xl border border-border bg-surface shadow-card last:mb-0">
                        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-border bg-surface-muted/40 px-4 py-4 sm:px-5">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">{{ $assignment->title }}</p>
                                <p class="mt-1 text-xs">
                                    <span class="text-ink-muted">Subject:</span>
                                    @if ($assignment->subject_id)
                                        <span class="font-medium text-ink">{{ $assignment->subject->name ?? '—' }}</span>
                                    @else
                                        <span class="font-medium text-ink-muted">General (no subject)</span>
                                    @endif
                                    <span class="text-ink-muted"> · </span>
                                    {{ $assignment->student_id ? 'Single student' : 'Whole class' }}
                                </p>
                            </div>
                            <a href="{{ staff_route('assignments.submissions.index', $assignment) }}" class="shrink-0 rounded-lg border border-border bg-surface px-3 py-2 text-xs font-semibold text-accent shadow-sm transition hover:bg-surface-muted">Open grading</a>
                        </header>
                        <div class="overflow-x-auto px-2 py-3 sm:px-3">
                            @if ($assignment->submissions->isEmpty())
                                <p class="px-3 py-6 text-center text-sm text-ink-muted">No submissions yet.</p>
                            @else
                                <table class="w-full min-w-[720px] text-left text-sm">
                                    <thead class="border-b border-border text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                        <tr>
                                            <th class="whitespace-nowrap px-3 py-2">Student</th>
                                            <th class="whitespace-nowrap px-3 py-2">Roll no.</th>
                                            <th class="whitespace-nowrap px-3 py-2">Submitted</th>
                                            <th class="whitespace-nowrap px-3 py-2 text-right">Marks</th>
                                            <th class="whitespace-nowrap px-3 py-2 text-right">File</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border/70">
                                        @foreach ($assignment->submissions as $sub)
                                            <tr class="bg-surface">
                                                <td class="whitespace-nowrap px-3 py-2.5 font-medium text-ink">{{ $sub->student->full_name ?? 'Student #'.$sub->student_id }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs text-ink-muted">{{ $sub->student->rollNoForBatch((int) $assignment->batch_id) ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-ink">{{ $sub->submitted_at?->displayDateTimeSeconds() ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink">
                                                    @if ($sub->marks !== null)
                                                        {{ number_format((float) $sub->marks, 0) }}
                                                    @else
                                                        <span class="text-ink-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                                    @if ($sub->file_path)
                                                        <a href="{{ \App\Support\StoredPublicPath::url($sub->file_path) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">PDF</a>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </article>
                @empty
                    <x-lms.data-shell title="No assignments">
                        <p class="text-sm text-ink-muted">No assignments match this scope. Try another semester or subject, or create assignments for these classes.</p>
                    </x-lms.data-shell>
                @endforelse
            </section>

            <section id="quiz-tracking" class="scroll-mt-24">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-base font-semibold text-ink">Quizzes</h2>
                    <span class="text-sm text-ink-muted">{{ $quizzes->count() }} {{ Str::plural('item', $quizzes->count()) }}</span>
                </div>
                @forelse ($quizzes as $quiz)
                    <article class="mb-6 overflow-hidden rounded-2xl border border-border bg-surface shadow-card last:mb-0">
                        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-border bg-surface-muted/40 px-4 py-4 sm:px-5">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">{{ $quiz->title }}</p>
                                <p class="mt-1 text-xs">
                                    <span class="text-ink-muted">Subject:</span>
                                    @if ($quiz->subject_id)
                                        <span class="font-medium text-ink">{{ $quiz->subject->name ?? '—' }}</span>
                                    @else
                                        <span class="font-medium text-ink-muted">General (no subject)</span>
                                    @endif
                                    <span class="text-ink-muted"> · </span>
                                    {{ $quiz->student_id ? 'Single student' : 'Whole class' }}
                                </p>
                            </div>
                            <a href="{{ staff_route('quizzes.submissions.index', $quiz) }}" class="shrink-0 rounded-lg border border-border bg-surface px-3 py-2 text-xs font-semibold text-accent shadow-sm transition hover:bg-surface-muted">Open grading</a>
                        </header>
                        <div class="overflow-x-auto px-2 py-3 sm:px-3">
                            @if ($quiz->submissions->isEmpty())
                                <p class="px-3 py-6 text-center text-sm text-ink-muted">No submissions yet.</p>
                            @else
                                <table class="w-full min-w-[720px] text-left text-sm">
                                    <thead class="border-b border-border text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                        <tr>
                                            <th class="whitespace-nowrap px-3 py-2">Student</th>
                                            <th class="whitespace-nowrap px-3 py-2">Roll no.</th>
                                            <th class="whitespace-nowrap px-3 py-2">Submitted</th>
                                            <th class="whitespace-nowrap px-3 py-2 text-right">Marks</th>
                                            <th class="whitespace-nowrap px-3 py-2 text-right">File</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border/70">
                                        @foreach ($quiz->submissions as $sub)
                                            <tr class="bg-surface">
                                                <td class="whitespace-nowrap px-3 py-2.5 font-medium text-ink">{{ $sub->student->full_name ?? 'Student #'.$sub->student_id }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs text-ink-muted">{{ $sub->student->rollNoForBatch((int) $quiz->batch_id) ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-ink">{{ $sub->submitted_at?->displayDateTimeSeconds() ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink">
                                                    @if ($sub->marks !== null)
                                                        {{ number_format((float) $sub->marks, 0) }}
                                                    @else
                                                        <span class="text-ink-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                                    @if ($sub->file_path)
                                                        <a href="{{ \App\Support\StoredPublicPath::url($sub->file_path) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">PDF</a>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </article>
                @empty
                    <x-lms.data-shell title="No quizzes">
                        <p class="text-sm text-ink-muted">No quizzes match this scope.</p>
                    </x-lms.data-shell>
                @endforelse
            </section>
        </div>
    @endif

    @if ($isQuizTracking && $years->isNotEmpty() && ($hasBatchScope ?? false))
        <script>
            document.getElementById('quiz-tracking')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        </script>
    @endif
@endsection
