{{--
  Expected: $subjectBlock with subject_name, subject_code, assignments, quizzes, materials
  Optional: $openSubject (bool), $subjectDetailUrl (?string)
--}}
@php
    $assignmentCount = count($subjectBlock['assignments'] ?? []);
    $quizCount = count($subjectBlock['quizzes'] ?? []);
    $materialCount = count($subjectBlock['materials'] ?? []);
    $openSubject = $openSubject ?? false;
@endphp
<details class="group overflow-hidden rounded-xl border border-border bg-surface" @if ($openSubject) open @endif>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 sm:px-5 [&::-webkit-details-marker]:hidden">
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-ink">{{ $subjectBlock['subject_name'] }}</p>
            @if (! empty($subjectBlock['subject_code']))
                <p class="mt-0.5 text-xs text-ink-muted">{{ $subjectBlock['subject_code'] }}</p>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <span class="hidden text-xs text-ink-muted sm:inline">
                {{ $assignmentCount }} assign · {{ $quizCount }} quiz · {{ $materialCount }} files
            </span>
            @if (! empty($subjectDetailUrl))
                <a
                    href="{{ $subjectDetailUrl }}"
                    class="rounded-md px-2 py-1 text-xs font-semibold text-accent hover:bg-accent-soft"
                    onclick="event.stopPropagation()"
                >Open</a>
            @endif
            <x-icons name="chevron-down" class="h-4 w-4 text-ink-muted transition group-open:rotate-180" />
        </div>
    </summary>

    <div class="space-y-3 border-t border-border bg-surface-muted/10 p-3 sm:p-4">
        @if (! empty($subjectBlock['sessional']))
            <div class="rounded-lg border border-border bg-surface px-3 py-2.5 text-sm">
                <span class="text-ink-muted">Sessional total</span>
                <span @class(['lms-mark-value', 'lms-mark-value--total', 'ml-2', 'lms-mark-value--empty' => ($subjectBlock['sessional']['total'] ?? null) === null])>
                    {{ \App\Support\SessionalMarksheetWeights::formatPercent($subjectBlock['sessional']['total'] ?? null, false) }}
                </span>
            </div>
        @endif

        <details class="rounded-lg border border-border bg-surface" @if ($assignmentCount > 0) open @endif>
            <summary class="cursor-pointer list-none px-3 py-2.5 text-xs font-bold uppercase tracking-wider text-ink-muted [&::-webkit-details-marker]:hidden">
                Assignments ({{ $assignmentCount }})
            </summary>
            <div class="border-t border-border px-3 pb-3 pt-2">
                @if ($assignmentCount === 0)
                    <p class="text-sm text-ink-muted">No assignments recorded.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-border text-left text-xs uppercase tracking-wide text-ink-muted">
                                    <th class="px-2 py-2 font-semibold">#</th>
                                    <th class="px-2 py-2 font-semibold">Title</th>
                                    <th class="px-2 py-2 font-semibold">Due</th>
                                    <th class="px-2 py-2 font-semibold">Status</th>
                                    <th class="px-2 py-2 font-semibold text-right">Marks</th>
                                    <th class="px-2 py-2 font-semibold">Teacher file</th>
                                    <th class="px-2 py-2 font-semibold">Student file</th>
                                    <th class="px-2 py-2 font-semibold">Submitted</th>
                                    <th class="px-2 py-2 font-semibold">Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subjectBlock['assignments'] as $i => $row)
                                    <tr class="border-t border-border/70 align-top">
                                        <td class="px-2 py-2 text-ink-muted">{{ $i + 1 }}</td>
                                        <td class="px-2 py-2 font-medium text-ink">{{ $row['title'] }}</td>
                                        <td class="px-2 py-2 whitespace-nowrap text-ink-muted">
                                            {{ $row['due_at'] ? \Illuminate\Support\Carbon::parse($row['due_at'])->format('M j, Y g:i A') : '—' }}
                                        </td>
                                        <td class="px-2 py-2 text-ink-muted">{{ $row['status'] }}</td>
                                        <td class="px-2 py-2 text-right">
                                            <span @class(['lms-mark-value', 'lms-mark-value--empty' => blank($row['grade'])])>{{ $row['grade'] ?? '—' }}</span>
                                        </td>
                                        <td class="px-2 py-2">
                                            @if ($row['teacher_file_url'])
                                                <a href="{{ $row['teacher_file_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">Download</a>
                                            @else
                                                <span class="text-ink-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2">
                                            @if ($row['submission_file_url'])
                                                <a href="{{ $row['submission_file_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">Download</a>
                                            @else
                                                <span class="text-ink-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2 whitespace-nowrap text-ink-muted">
                                            {{ $row['submitted_at'] ? \Illuminate\Support\Carbon::parse($row['submitted_at'])->format('M j, Y g:i A') : '—' }}
                                        </td>
                                        <td class="px-2 py-2 text-ink-muted">{{ filled($row['teacher_note']) ? $row['teacher_note'] : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </details>

        <details class="rounded-lg border border-border bg-surface" @if ($quizCount > 0) open @endif>
            <summary class="cursor-pointer list-none px-3 py-2.5 text-xs font-bold uppercase tracking-wider text-ink-muted [&::-webkit-details-marker]:hidden">
                Quizzes ({{ $quizCount }})
            </summary>
            <div class="border-t border-border px-3 pb-3 pt-2">
                @if ($quizCount === 0)
                    <p class="text-sm text-ink-muted">No quizzes recorded.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-border text-left text-xs uppercase tracking-wide text-ink-muted">
                                    <th class="px-2 py-2 font-semibold">#</th>
                                    <th class="px-2 py-2 font-semibold">Title</th>
                                    <th class="px-2 py-2 font-semibold">Scheduled</th>
                                    <th class="px-2 py-2 font-semibold">Status</th>
                                    <th class="px-2 py-2 font-semibold text-right">Marks</th>
                                    <th class="px-2 py-2 font-semibold">Teacher file</th>
                                    <th class="px-2 py-2 font-semibold">Student file</th>
                                    <th class="px-2 py-2 font-semibold">Submitted</th>
                                    <th class="px-2 py-2 font-semibold">Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subjectBlock['quizzes'] as $i => $row)
                                    <tr class="border-t border-border/70 align-top">
                                        <td class="px-2 py-2 text-ink-muted">{{ $i + 1 }}</td>
                                        <td class="px-2 py-2 font-medium text-ink">{{ $row['title'] }}</td>
                                        <td class="px-2 py-2 whitespace-nowrap text-ink-muted">
                                            {{ $row['scheduled_at'] ? \Illuminate\Support\Carbon::parse($row['scheduled_at'])->format('M j, Y g:i A') : '—' }}
                                        </td>
                                        <td class="px-2 py-2 text-ink-muted">{{ $row['status'] }}</td>
                                        <td class="px-2 py-2 text-right">
                                            <span @class(['lms-mark-value', 'lms-mark-value--empty' => blank($row['grade'])])>{{ $row['grade'] ?? '—' }}</span>
                                        </td>
                                        <td class="px-2 py-2">
                                            @if ($row['teacher_file_url'])
                                                <a href="{{ $row['teacher_file_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">
                                                    {{ ! empty($row['teacher_is_link']) ? 'Open link' : 'Download' }}
                                                </a>
                                            @else
                                                <span class="text-ink-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2">
                                            @if ($row['submission_file_url'])
                                                <a href="{{ $row['submission_file_url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">Download</a>
                                            @else
                                                <span class="text-ink-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2 whitespace-nowrap text-ink-muted">
                                            {{ $row['submitted_at'] ? \Illuminate\Support\Carbon::parse($row['submitted_at'])->format('M j, Y g:i A') : '—' }}
                                        </td>
                                        <td class="px-2 py-2 text-ink-muted">{{ filled($row['teacher_note']) ? $row['teacher_note'] : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </details>

        <details class="rounded-lg border border-border bg-surface">
            <summary class="cursor-pointer list-none px-3 py-2.5 text-xs font-bold uppercase tracking-wider text-ink-muted [&::-webkit-details-marker]:hidden">
                Course materials ({{ $materialCount }})
            </summary>
            <div class="border-t border-border px-3 pb-3 pt-2">
                @if ($materialCount === 0)
                    <p class="text-sm text-ink-muted">No materials stored.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-border text-left text-xs uppercase tracking-wide text-ink-muted">
                                    <th class="px-2 py-2 font-semibold">#</th>
                                    <th class="px-2 py-2 font-semibold">File</th>
                                    <th class="px-2 py-2 font-semibold">Type</th>
                                    <th class="px-2 py-2 font-semibold">Download</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subjectBlock['materials'] as $i => $material)
                                    <tr class="border-t border-border/70">
                                        <td class="px-2 py-2 text-ink-muted">{{ $i + 1 }}</td>
                                        <td class="px-2 py-2 font-medium text-ink">{{ $material['label'] }}</td>
                                        <td class="px-2 py-2 uppercase text-ink-muted">{{ $material['kind'] }}</td>
                                        <td class="px-2 py-2">
                                            @if ($material['url'])
                                                <a href="{{ $material['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">Download</a>
                                            @else
                                                <span class="text-ink-muted">Unavailable</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </details>
    </div>
</details>
