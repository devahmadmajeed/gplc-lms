@if ($rows === [])
    <p class="text-sm text-ink-muted">No students with pending previous or current semester balances match your filters.</p>
@else
    @php
        $grandTotalPending = collect($rows)->sum(fn (array $row): float => (float) $row['summary']['total_outstanding']);
        $exportParams = array_filter([
            'q' => $filterQueryParams['q'] ?? null,
            'batch_id' => $filterQueryParams['batch_id'] ?? null,
            'gender' => $filterQueryParams['gender'] ?? null,
        ]);
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-muted">
            {{ count($rows) }} {{ Str::plural('student', count($rows)) }} with previous or current semester balances
        </p>
        <a
            href="{{ route('fees.prior-semester-dues.export', $exportParams) }}"
            class="inline-flex items-center rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:bg-surface-muted"
        >
            Download Excel
        </a>
    </div>

    <div class="lms-bordered-table-wrap overflow-hidden rounded-xl border border-border">
        <table class="lms-bordered-table">
            <thead>
                <tr>
                    <th class="w-12">Sr</th>
                    <th>Student</th>
                    <th>Roll no.</th>
                    <th>Current section</th>
                    <th class="text-right">Total pending</th>
                    <th class="text-right">Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        /** @var \App\Models\Student $student */
                        $student = $row['student'];
                        $summary = $row['summary'];
                        $rollDisplay = \App\Support\StudentRoll::display($student->currentEnrollment?->roll_no);
                        $currentSection = $student->currentEnrollment?->batch?->displayLabel() ?? '—';
                        $detailParams = $filterQueryParams ?? [];
                    @endphp
                    <tr>
                        <td class="tabular-nums text-ink-muted">{{ $loop->iteration }}</td>
                        <td class="!font-semibold !text-ink">{{ $student->full_name }}</td>
                        <td class="font-mono !font-semibold !text-ink">{{ $rollDisplay !== '' ? $rollDisplay : '—' }}</td>
                        <td class="!font-medium !text-ink">{{ $currentSection }}</td>
                        <td class="text-right font-mono !font-bold tabular-nums text-amber-950">
                            @money($summary['total_outstanding'])
                        </td>
                        <td class="shrink-0 whitespace-nowrap text-right">
                            <a
                                href="{{ route('students.fee-record.print', $student) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent shadow-sm hover:bg-surface-muted"
                            >
                                View
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="!text-right !text-xs !font-bold uppercase tracking-wide text-ink-muted">Total</td>
                    <td class="text-right font-mono !font-bold tabular-nums text-amber-950">@money($grandTotalPending)</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
