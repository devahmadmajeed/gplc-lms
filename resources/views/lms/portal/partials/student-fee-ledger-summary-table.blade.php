@php
    $summary = $summary ?? [];
    $funds = $summary['funds'] ?? [];
@endphp
<div class="overflow-hidden rounded-xl border border-border bg-surface shadow-sm">
    <div class="border-b border-border bg-surface-muted/70 px-4 py-3 sm:px-5">
        <h2 class="text-sm font-semibold text-ink sm:text-base">
            {{ $summary['heading'] ?? '—' }}
            @if ($summary['is_previous_semester'] ?? false)
                <span class="ml-1 text-xs font-medium text-ink-muted">(previous semester)</span>
            @endif
        </h2>
    </div>
    <table class="w-full border-collapse text-sm">
        <tbody>
            <tr class="border-b border-border/80">
                <th class="w-1/2 bg-surface-muted/30 px-4 py-3 text-left font-medium text-ink sm:px-5">Total tuition fee</th>
                <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-ink sm:px-5">
                    @if (($summary['has_charges'] ?? false) || ($summary['total_tuition'] ?? 0) > 0)
                        @money((float) ($summary['total_tuition'] ?? 0))
                    @else
                        <span class="text-ink-muted">—</span>
                    @endif
                </td>
            </tr>
            <tr class="border-b border-border/80">
                <th class="bg-surface-muted/30 px-4 py-3 text-left align-top font-medium text-ink sm:px-5">
                    @if ($funds !== [])
                        <ul class="space-y-1">
                            @foreach ($funds as $fund)
                                <li class="flex items-baseline justify-between gap-3">
                                    <span>{{ $fund['name'] ?? 'Fund' }}</span>
                                    <span class="shrink-0 font-mono text-xs font-semibold tabular-nums text-ink-muted">@money((float) ($fund['amount'] ?? 0))</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-ink-muted">No funds</span>
                    @endif
                </th>
                <td class="px-4 py-3 text-right align-top font-mono font-semibold tabular-nums text-ink sm:px-5">
                    @if ($funds !== [])
                        @money((float) ($summary['total_funds'] ?? 0))
                    @else
                        <span class="text-ink-muted">—</span>
                    @endif
                </td>
            </tr>
            <tr class="border-b border-border/80">
                <td class="bg-surface-muted/30 px-4 py-3 sm:px-5">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-ink-muted">Total paid</span>
                    <span class="mt-1 block font-mono font-semibold tabular-nums text-emerald-800">
                        @if (($summary['has_charges'] ?? false) || ($summary['total_paid'] ?? 0) > 0)
                            @money((float) ($summary['total_paid'] ?? 0))
                        @else
                            <span class="text-ink-muted">—</span>
                        @endif
                    </span>
                </td>
                <td class="px-4 py-3 text-right sm:px-5">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-ink-muted">Total tuition + funds</span>
                    <span class="mt-1 block font-mono font-semibold tabular-nums text-ink">
                        @if (($summary['has_charges'] ?? false) || ($summary['total_receivable'] ?? 0) > 0)
                            @money((float) ($summary['total_receivable'] ?? 0))
                        @else
                            <span class="text-ink-muted">—</span>
                        @endif
                    </span>
                </td>
            </tr>
            <tr class="bg-amber-50/80">
                <th class="px-4 py-3.5 text-left font-semibold text-amber-950 sm:px-5">Balance</th>
                <td class="px-4 py-3.5 text-right font-mono text-base font-bold tabular-nums text-amber-950 sm:px-5">
                    @if (($summary['has_charges'] ?? false) || ($summary['balance'] ?? 0) != 0)
                        @money((float) ($summary['balance'] ?? 0))
                    @else
                        <span class="text-ink-muted">—</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</div>
