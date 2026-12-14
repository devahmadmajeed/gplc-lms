@php
    /** @var \Illuminate\Support\Collection<int, object> $rows */
    $rows = $rows ?? collect();
    $showQuestion = (bool) ($showQuestion ?? true);
    $showChoice = (bool) ($showChoice ?? true);
@endphp

@if ($rows->isEmpty())
    <p class="text-sm text-ink-muted">No matching student responses.</p>
@else
    <div class="overflow-x-auto rounded-xl border border-border">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-border bg-surface-muted/50 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                <tr>
                    <th class="px-3 py-2.5">Student</th>
                    <th class="px-3 py-2.5">Roll no.</th>
                    <th class="px-3 py-2.5">Subject</th>
                    <th class="px-3 py-2.5">Teacher</th>
                    @if ($showQuestion)
                        <th class="px-3 py-2.5">Question</th>
                    @endif
                    @if ($showChoice)
                        <th class="px-3 py-2.5">Answer</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-border/80">
                @foreach ($rows as $row)
                    <tr class="align-top">
                        <td class="px-3 py-2.5 font-medium text-ink">{{ $row->student_name }}</td>
                        <td class="px-3 py-2.5 tabular-nums text-ink-muted">{{ $row->roll_no ?: '—' }}</td>
                        <td class="px-3 py-2.5 text-ink-muted">{{ $row->subject_name }}</td>
                        <td class="px-3 py-2.5 text-ink-muted">{{ $row->teacher_name ?: '—' }}</td>
                        @if ($showQuestion)
                            <td class="px-3 py-2.5 text-ink-muted">{{ $row->question_body }}</td>
                        @endif
                        @if ($showChoice)
                            <td class="px-3 py-2.5">
                                <span
                                    class="inline-flex items-center gap-1.5 font-semibold text-ink"
                                >
                                    <span class="h-2 w-2 rounded-full" style="background: {{ $colors[$row->choice] ?? '#94a3b8' }}"></span>
                                    {{ $row->choice }} — {{ $scale[$row->choice] ?? $row->choice }}
                                </span>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
