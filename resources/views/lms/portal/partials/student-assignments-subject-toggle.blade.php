@php
    /** @var object $group */
    /** @var \App\Models\Student $student */
    /** @var \Illuminate\Support\Collection<int, \App\Models\AssignmentSubmission> $assignmentSubmissions */
    $open = $open ?? true;
@endphp
<details class="lms-subject-toggle rounded-2xl border border-border bg-surface shadow-card" @if ($open) open @endif>
    <summary class="ism-toggle-summary flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 rounded-t-2xl bg-gradient-to-r from-accent to-indigo-700 px-4 py-3.5 text-white sm:gap-3 sm:px-5">
        <span class="flex min-w-0 items-center gap-2">
            <svg class="ism-toggle-arrow h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
            <span class="truncate text-base font-semibold">{{ $group->subject_name }}</span>
        </span>
        <span class="shrink-0 rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">{{ $group->assignments->count() }} {{ Str::plural('assignment', $group->assignments->count()) }}</span>
    </summary>
    <div class="rounded-b-2xl border-t border-border/80 px-2 pb-3 pt-1 sm:px-3">
        <div class="lms-fit-table-wrap" role="region" aria-label="{{ $group->subject_name }} assignments">
            <table class="lms-fit-table lms-student-assignments-table lms-stack-on-mobile text-left text-sm">
                <thead class="bg-surface-muted/60 text-xs font-bold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="lms-col-assigned-by py-2.5">Assigned by</th>
                        <th class="lms-col-assigned py-2.5">Assigned</th>
                        <th class="lms-col-title py-2.5">Title</th>
                        <th class="lms-col-due py-2.5">Due</th>
                        <th class="lms-col-file py-2.5">File</th>
                        <th class="lms-col-grade py-2.5">Grade</th>
                        <th class="lms-col-status py-2.5">Status</th>
                        <th class="lms-col-actions py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/70">
                    @foreach ($group->assignments as $assignment)
                        @php
                            $submission = $assignmentSubmissions->get((int) $assignment->id);
                            $due = $assignment->effectiveDueAt();
                            $status = $assignment->studentStatusFor($submission, $student);
                            $assignedBy = $group->assigned_by;
                            if ((int) $assignment->subject_id === 0) {
                                $assignedBy = '—';
                            }
                        @endphp
                        <tr class="hover:bg-surface-muted/30">
                            <td class="lms-col-assigned-by py-2.5" data-label="Assigned by">
                                <span class="lms-teacher-name" title="{{ $assignedBy }}">{{ $assignedBy }}</span>
                            </td>
                            <td class="lms-col-assigned py-2.5 text-ink" data-label="Assigned">{{ $assignment->created_at?->displayDate() ?? '—' }}</td>
                            <td class="lms-col-title py-2.5 font-medium text-ink" data-label="Title">
                                <span class="lms-cell-truncate" title="{{ $assignment->title }}">{{ $assignment->title }}</span>
                            </td>
                            <td class="lms-col-due py-2.5 text-ink" data-label="Due">{{ $due?->displayDate() ?? '—' }}</td>
                            <td class="lms-col-file py-2.5" data-label="File">
                                @if ($assignment->pdf_path)
                                    <x-lms.download-link :href="route('student.assignments.file.download', $assignment)" />
                                @else
                                    <span class="text-xs text-ink-muted">—</span>
                                @endif
                            </td>
                            <td class="lms-col-grade py-2.5 text-ink" data-label="Grade">
                                @php $gradeDisplay = $assignment->formatSubmissionGrade($submission); @endphp
                                @if ($gradeDisplay !== null)
                                    <span class="font-semibold">{{ $gradeDisplay }}</span>
                                @elseif ($submission !== null)
                                    <span class="text-xs text-ink-muted">Pending</span>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>
                            <td class="lms-col-status py-2.5" data-label="Status">
                                <span class="inline-flex max-w-full rounded-full px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $status['class'] }}">{{ $status['label'] }}</span>
                            </td>
                            <td class="lms-col-actions py-2.5" data-label="Actions">
                                @include('lms.portal.partials.student-assignment-row-actions', [
                                    'assignment' => $assignment,
                                    'submission' => $submission,
                                    'student' => $student,
                                ])
                            </td>
                        </tr>
                        @if (filled($assignment->instructions))
                            <tr class="lms-instruction-row bg-surface-muted/25">
                                <td colspan="8" class="px-3 py-2.5 sm:px-4" data-label="">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Instructions</p>
                                    <p class="mt-1 whitespace-pre-wrap text-xs leading-relaxed text-ink-muted">{{ $assignment->instructions }}</p>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</details>
