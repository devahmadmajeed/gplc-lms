@if ($semesterError ?? null)
    <div class="mb-4 rounded-xl border border-amber-200/80 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        {{ $semesterError }}
    </div>
@endif

@if ($semesterDateHint ?? null)
    <p class="mb-4 text-xs text-ink-muted">
        Semester dates for this section (from Batches): <span class="font-semibold text-ink">{{ $semesterDateHint['from'] }} – {{ $semesterDateHint['to'] }}</span>
    </p>
@elseif (($batchId ?? null) || ($studentId ?? null))
    <p class="mb-4 text-xs text-amber-800">
        Semester filter needs start and end dates on the class section — set them under Academic → Batches.
    </p>
@endif

@if ($report ?? null)
    @include('lms.attendance.partials.student-report-detail', [
        'report' => $report,
        'dateFilter' => $dateFilter,
        'hasCustomRange' => $hasCustomRange,
        'selectedPreset' => $selectedPreset,
        'selectedDate' => $selectedDate,
    ])
@elseif ($batchId && ! ($studentId ?? null))
    <form method="get" action="{{ staff_route('attendance.report.section.print') }}" target="_blank" class="border-t border-border pt-5">
        <input type="hidden" name="batch_id" value="{{ $batchId }}">
        @if ($hasCustomRange)
            <input type="hidden" name="from" value="{{ $dateFilter['from'] }}">
            <input type="hidden" name="to" value="{{ $dateFilter['to'] }}">
        @elseif ($selectedPreset)
            <input type="hidden" name="preset" value="{{ $selectedPreset }}">
        @else
            <input type="hidden" name="date" value="{{ $selectedDate }}">
        @endif
        <p class="mb-1 text-sm font-semibold text-ink">{{ $batch?->displayLabel() }}</p>
        <p class="mb-4 text-sm text-ink-muted">
            Period: <span class="font-semibold text-ink">{{ $dateFilter['label'] }}</span>
            @if ($dateFilter['from'] !== $dateFilter['to'])
                <span>({{ $dateFilter['from'] }} to {{ $dateFilter['to'] }})</span>
            @endif
        </p>
        <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Open printable section report</button>
    </form>
@elseif ($studentId && ! ($report ?? null))
    <p class="border-t border-border pt-5 text-sm text-ink-muted">Select a student above to load the detailed attendance sheet.</p>
@endif
