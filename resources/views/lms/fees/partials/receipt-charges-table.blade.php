@php
    $gbpRate = \App\Support\GbpFeeCharge::parseRate($gbpRate ?? old('gbp_rate_pkr'));
@endphp
<div class="overflow-x-auto rounded-2xl border border-border">
    <table class="w-full min-w-[860px] text-left text-sm">
        <thead>
            <tr class="border-b border-border bg-surface-muted/80 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                <th class="px-3 py-3">Type</th>
                <th class="px-3 py-3">Description</th>
                <th class="px-3 py-3">Due</th>
                <th class="px-3 py-3 text-right">Charged</th>
                <th class="px-3 py-3 text-right">Already paid</th>
                <th class="px-3 py-3 text-right">Outstanding</th>
                <th class="px-3 py-3 text-right">Pay now</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border/80">
            @foreach ($charges as $charge)
                @php
                    $charged = (float) $charge->amount;
                    $paid = (float) $charge->paid_amount;
                    $out = max(0, \App\Support\MoneyAmount::wholeRupees($charged - $paid));
                    $isFine = (string) $charge->source === 'fine';
                    $isFund = ! $isFine && ($charge->fee_fund_id !== null || str_contains((string) $charge->source, 'fund'));
                    $src = (string) $charge->source;
                    $isInst = ! $isFine && ! $isFund && (str_contains($src, 'installment') || $src === 'semester_installment');
                    $nativeCurrency = \App\Support\GbpFeeCharge::nativeCurrency($charge);
                    $typeLabel = $isFine ? 'Fine' : ($isFund ? 'Fund' : ($isInst ? 'Semester installment' : 'Semester fee'));
                    $typeClass = $isFine ? 'bg-rose-100 text-rose-900' : ($isFund ? 'bg-amber-100 text-amber-900' : ($isInst ? 'bg-sky-100 text-sky-950' : 'bg-slate-100 text-slate-800'));
                    $chargedLabels = \App\Support\GbpFeeCharge::dualLabels($charge, $charged, $gbpRate);
                    $paidLabels = \App\Support\GbpFeeCharge::dualLabels($charge, $paid, $gbpRate);
                    $outLabels = \App\Support\GbpFeeCharge::dualLabels($charge, $out, $gbpRate);
                @endphp
                <tr class="bg-surface hover:bg-surface-muted/30">
                    <td class="px-3 py-2.5">
                        <span class="inline-flex rounded-lg px-2 py-0.5 text-[11px] font-semibold {{ $typeClass }}">{{ $typeLabel }}</span>
                        <span class="mt-1 inline-flex rounded-lg bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-950">GBP</span>
                        <span class="mt-1 inline-flex rounded-lg bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-950">PKR</span>
                    </td>
                    <td class="px-3 py-2.5 font-medium text-ink">{{ $charge->display_title ?? $charge->title }}</td>
                    <td class="px-3 py-2.5 text-ink-muted">{{ $charge->due_on?->displayDate() ?? '—' }}</td>
                    <td class="receipt-dual-amount px-3 py-2.5 text-right font-mono tabular-nums text-ink" data-amount="{{ \App\Support\MoneyAmount::wholeRupees($charged) }}" data-currency="{{ $nativeCurrency }}">
                        <span class="receipt-dual-gbp block">{{ $chargedLabels['gbp'] }}</span>
                        <span class="receipt-dual-pkr block text-ink-muted">{{ $chargedLabels['pkr'] }}</span>
                    </td>
                    <td class="receipt-dual-amount px-3 py-2.5 text-right font-mono tabular-nums text-ink-muted" data-amount="{{ \App\Support\MoneyAmount::wholeRupees($paid) }}" data-currency="{{ $nativeCurrency }}">
                        <span class="receipt-dual-gbp block">{{ $paidLabels['gbp'] }}</span>
                        <span class="receipt-dual-pkr block">{{ $paidLabels['pkr'] }}</span>
                    </td>
                    <td class="receipt-dual-amount px-3 py-2.5 text-right font-mono font-semibold tabular-nums text-ink" data-amount="{{ $out }}" data-currency="{{ $nativeCurrency }}">
                        <span class="receipt-dual-gbp block">{{ $outLabels['gbp'] }}</span>
                        <span class="receipt-dual-pkr block">{{ $outLabels['pkr'] }}</span>
                    </td>
                    <td class="px-3 py-2.5 text-right">
                        <input type="number"
                               step="1"
                               min="0"
                               max="{{ $out }}"
                               data-outstanding="{{ $out }}"
                               data-currency="{{ $nativeCurrency }}"
                               data-line-label="{{ $charge->display_title ?? $charge->title }}"
                               name="pay[{{ $charge->id }}]"
                               value="{{ old('pay.'.$charge->id) }}"
                               placeholder="0"
                               class="receipt-pay-input w-28 rounded-lg border border-border px-2 py-1.5 text-right font-mono text-sm tabular-nums focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent">
                        <span class="receipt-pay-converted mt-1 block text-[11px] font-semibold text-ink-muted">{{ $nativeCurrency === 'gbp' ? 'GBP' : 'PKR' }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        @if (! empty($showOutstandingFooter))
            @php
                $outstandingGbpTotal = (int) ($outstandingGbpTotal ?? 0);
                $outstandingPkrTotal = (int) ($outstandingPkrTotal ?? $outstandingTotal ?? 0);
                $combinedPkr = $outstandingPkrTotal + (($gbpRate !== null) ? \App\Support\GbpFeeCharge::pkrFromGbp($outstandingGbpTotal, $gbpRate) : 0);
                $combinedGbp = $outstandingGbpTotal + (($gbpRate !== null) ? \App\Support\GbpFeeCharge::gbpFromPkr($outstandingPkrTotal, $gbpRate) : 0);
            @endphp
            <tfoot>
                <tr class="border-t border-border bg-amber-50/80">
                    <td colspan="5" class="px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-ink-muted">Outstanding total</td>
                    <td class="px-3 py-2.5 text-right font-mono text-base font-bold tabular-nums text-amber-950">
                        <span class="receipt-outstanding-gbp block">{{ $gbpRate !== null ? \App\Support\GbpFeeCharge::formatGbpExact($combinedGbp) : \App\Support\GbpFeeCharge::formatGbp($outstandingGbpTotal) }}</span>
                        <span class="receipt-outstanding-pkr block text-sm font-semibold">{{ $gbpRate !== null ? \App\Support\GbpFeeCharge::formatPkr($combinedPkr) : \App\Support\GbpFeeCharge::formatPkr($outstandingPkrTotal) }}</span>
                    </td>
                    <td class="px-3 py-2.5"></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
