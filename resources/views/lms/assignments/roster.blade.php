@extends('layouts.app')
@section('title', 'Assignment roster — '.config('app.name'))
@section('heading', 'Assignment roster')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6 flex flex-wrap items-center gap-4">
        <a href="{{ staff_route('assignments.index') }}" class="text-sm font-semibold text-accent">← Assignments</a>
        <a href="{{ staff_route('assignments.edit', $assignment) }}" class="text-sm font-semibold text-ink-muted">Edit assignment</a>
        <span class="rounded-full bg-accent-soft px-3 py-1 text-xs font-semibold text-accent">{{ $assignment->gradingSchemeLabel() }}</span>
    </div>

    <form method="post" action="{{ staff_route('assignments.roster.settings', $assignment) }}" class="mb-8 grid gap-4 rounded-2xl border border-border bg-surface p-5 shadow-card lg:grid-cols-2">
        @csrf @method('PUT')
        @if ($assignment->usesMarksGrading())
            <label class="block">
                <input type="number" step="0.01" min="0" inputmode="decimal" data-lms-decimal-mark="1" name="max_marks" value="{{ old('max_marks', $assignment->max_marks) }}" required class="lms-mark-input w-full rounded-xl border border-border px-3 py-2 text-sm">
            </label>
        @endif
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Late due date</span>
            <input type="datetime-local" name="late_due_at" value="{{ old('late_due_at', $assignment->late_due_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Total assignments (subject)</span>
            <input type="number" min="0" name="grading_total_assignments" value="{{ old('grading_total_assignments', $gradingMeta->grading_total_assignments ?? '') }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Total quizzes (subject)</span>
            <input type="number" min="0" name="grading_total_quizzes" value="{{ old('grading_total_quizzes', $gradingMeta->grading_total_quizzes ?? '') }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
        </label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_late_submission" value="1" @checked(old('allow_late_submission', $assignment->allow_late_submission)) class="rounded border-border"> Allow late submission (allocated students only)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="submissions_closed" value="1" @checked(old('submissions_closed', $assignment->submissions_closed)) class="rounded border-border"> Close all submissions</label>
        <div class="lg:col-span-2"><button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white">Save settings</button></div>
    </form>

    <form method="post" action="{{ staff_route('assignments.roster.marks', $assignment) }}">
        @csrf @method('PUT')
        <x-lms.data-shell :contentOverflow="true" title="Students — {{ $assignment->batch?->displayLabel() ?? '' }} · {{ $assignment->subject->name ?? 'Subject' }}">
            <div class="lms-fit-table-wrap">
                    <table class="lms-fit-table lms-roster-table text-left text-sm">
                    <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="lms-col-submitted py-2.5">Submitted</th>
                            <th class="lms-col-roll py-2.5">Roll</th>
                            <th class="lms-roster-col-name py-2.5">Student</th>
                            <th class="lms-roster-col-file py-2.5">Submission</th>
                            <th class="lms-roster-col-mark py-2.5">{{ $assignment->rosterMarkingColumnLabel() }}</th>
                            <th class="lms-col-status py-2.5">Status</th>
                            <th class="lms-col-actions py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @foreach ($students as $student)
                            @php
                                $sub = $submissions->get((int) $student->id);
                                $status = $assignment->rosterStatusFor($sub);
                            @endphp
                            <tr>
                                <td class="lms-col-submitted py-2.5 text-xs text-ink-muted">
                                    @if ($sub)
                                        {{ $sub->submitted_at?->displayDate() }}{{ $sub->is_late ? ' (late)' : '' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="lms-col-roll py-2.5 font-mono text-xs">{{ $student->rollNoForBatch((int) $assignment->batch_id) ?? '—' }}</td>
                                <td class="lms-roster-col-name py-2.5 font-medium">{{ $student->full_name }}</td>
                                <td class="lms-roster-col-file py-2.5">
                                    @include('lms.partials.open-submission-link', ['url' => $sub?->file_path ? \App\Support\StoredPublicPath::url($sub->file_path) : null])
                                </td>
                                <td class="lms-roster-col-mark py-2.5">
                                    @include('lms.assignments.partials.roster-marking-input', [
                                        'gradable' => $assignment,
                                        'student' => $student,
                                        'sub' => $sub,
                                    ])
                                </td>
                                <td class="lms-col-status py-2.5">
                                    <span class="inline-flex max-w-full rounded-full px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $status['class'] }}">{{ $status['label'] }}</span>
                                </td>
                                <td class="lms-col-actions py-2.5">
                                    @include('lms.partials.roster-row-actions', [
                                        'feedbackUrl' => staff_route('assignments.feedback.thread', [$assignment, $student]),
                                        'feedbackPostUrl' => staff_route('assignments.feedback.store-teacher', [$assignment, $student]),
                                        'studentName' => $student->full_name,
                                        'reassignAction' => $sub ? staff_route('assignments.submission.reassign', [$assignment, $student]) : null,
                                        'reassignUntil' => $resubmitUntilByStudent[$student->id] ?? $assignment->effectiveDueAt()?->copy()->addDays(3)?->timezone(\App\Support\LmsDueDate::timezone())->format('Y-m-d\TH:i'),
                                    ])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save all grades</button>
            </div>
        </x-lms.data-shell>
    </form>

    @include('lms.assignments.partials.feedback-modal')
    @include('lms.partials.roster-reassign-modal')
@endsection

@push('scripts')
    @include('lms.assignments.partials.feedback-modal-script', ['feedbackTrigger' => '.js-feedback-open'])
@endpush
