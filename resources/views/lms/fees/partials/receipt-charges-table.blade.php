<div class="overflow-x-auto rounded-2xl border border-border">
    <table class="w-full min-w-[760px] text-left text-sm">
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
                    $typeLabel = $isFine ? 'Fine' : ($isFund ? 'Fund' : ($isInst ? 'Semester installment' : 'Semester fee'));
                    $typeClass = $isFine ? 'bg-rose-100 text-rose-900' : ($isFund ? 'bg-amber-100 text-amber-900' : ($isInst ? 'bg-sky-100 text-sky-950' : 'bg-slate-100 text-slate-800'));
                @endphp
                <tr class="bg-surface hover:bg-surface-muted/30">
                    <td class="px-3 py-2.5">
                        <span class="inline-flex rounded-lg px-2 py-0.5 text-[11px] font-semibold {{ $typeClass }}">{{ $typeLabel }}</span>
                    </td>
                    <td class="px-3 py-2.5 font-medium text-ink">{{ $charge->display_title ?? $charge->title }}</td>
                    <td class="px-3 py-2.5 text-ink-muted">{{ $charge->due_on?->displayDate() ?? '—' }}</td>
                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink">{{ \App\Support\MoneyAmount::formatMoneyDisplay($charged) }}</td>
                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink-muted">{{ \App\Support\MoneyAmount::formatMoneyDisplay($paid) }}</td>
                    <td class="px-3 py-2.5 text-right font-mono font-semibold tabular-nums text-ink">{{ \App\Support\MoneyAmount::formatMoneyDisplay($out) }}</td>
                    <td class="px-3 py-2.5 text-right">
                        <input type="number"
                               step="1"
                               min="0"
                               max="{{ $out }}"
                               data-outstanding="{{ $out }}"
                               data-line-label="{{ $charge->display_title ?? $charge->title }}"
                               name="pay[{{ $charge->id }}]"
                               value="{{ old('pay.'.$charge->id) }}"
                               placeholder="0"
                               class="receipt-pay-input w-28 rounded-lg border border-border px-2 py-1.5 text-right font-mono text-sm tabular-nums focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent">
                    </td>
                </tr>
            @endforeach
        </tbody>
        @if (! empty($showOutstandingFooter))
            <tfoot>
                <tr class="border-t border-border bg-amber-50/80">
                    <td colspan="5" class="px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-ink-muted">Outstanding total</td>
                    <td class="px-3 py-2.5 text-right font-mono text-base font-bold tabular-nums text-amber-950">{{ \App\Support\MoneyAmount::formatMoneyDisplay($outstandingTotal ?? 0) }}</td>
                    <td class="px-3 py-2.5"></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
