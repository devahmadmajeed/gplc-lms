<div class="mb-5 rounded-xl border border-emerald-200/90 bg-emerald-50/90 px-4 py-4 sm:px-5">
    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-900">Semester tuition fee</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-950 sm:text-3xl">
                @money((float) ($totalTuition ?? 0))
            </p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-900">University fees</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-950 sm:text-3xl">
                @money((float) ($totalOther ?? 0))
            </p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-900">Grand total</p>
            <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-950 sm:text-3xl">
                @money((float) ($totalReceived ?? 0))
            </p>
        </div>
    </div>
    <p class="mt-3 text-xs text-emerald-800/90">Non-void receipts for {{ $date }}.</p>
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
    <table class="w-full min-w-[820px] text-left text-sm">
        <thead>
            <tr class="border-b border-border bg-surface-muted/80">
                <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Date</th>
                <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Receipt</th>
                <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Roll</th>
                <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Student</th>
                <th class="px-3 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Method</th>
                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-ink-muted">Tuition fee</th>
                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-ink-muted">University fees</th>
                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-ink-muted">Grand total</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border/70">
            @forelse ($payments as $p)
                <tr class="bg-surface hover:bg-surface-muted/40">
                    <td class="px-3 py-3 font-medium text-ink">{{ $p->paid_on->displayDate() }}</td>
                    <td class="px-3 py-3">
                        <a href="{{ route('fees.receipts.print', $p) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:underline">
                            {{ $p->receipt_no }}
                        </a>
                    </td>
                    <td class="px-3 py-3 font-mono text-ink-muted">{{ \App\Support\StudentRoll::display($p->enrollment?->roll_no ?? '') }}</td>
                    <td class="px-3 py-3 font-medium text-ink">{{ $p->student?->full_name ?? '—' }}</td>
                    <td class="px-3 py-3 text-ink-muted">{{ \App\Support\FeePaymentMethod::label($p->method) }}</td>
                    <td class="px-3 py-3 text-right font-mono font-semibold tabular-nums text-ink">@money($p->collectedTuition())</td>
                    <td class="px-3 py-3 text-right font-mono font-semibold tabular-nums text-ink">@money($p->collectedOtherFees())</td>
                    <td class="px-3 py-3 text-right font-mono font-semibold tabular-nums text-ink">@money((float) $p->amount)</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-sm text-ink-muted">No receipts for this date.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
