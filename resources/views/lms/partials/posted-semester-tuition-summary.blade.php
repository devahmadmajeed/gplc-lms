@php
    /** @var array<int, array<string, mixed>> $summaries */
    $summaries = $summaries ?? [];
    $showEmpty = (bool) ($showEmpty ?? false);
    $shellTitle = $title ?? 'Posted semester tuition';
@endphp
@if ($summaries !== [])
    <x-lms.data-shell :title="$shellTitle">
        @foreach ($summaries as $block)
            @if (count($summaries) > 1)
                <p @class(['text-sm font-semibold text-ink', 'mt-0' => $loop->first, 'mt-6' => ! $loop->first])>
                    {{ $block['placement_label'] ?? $block['class_line'] ?? 'Placement' }}
                </p>
            @endif
            <dl @class(['grid gap-3 text-sm sm:grid-cols-2', 'mt-4 border-t border-border pt-4' => count($summaries) === 1 || $loop->first, 'mt-3' => count($summaries) > 1 && ! $loop->first])>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Total fee (list)</dt>
                    <dd class="mt-1 font-mono font-semibold tabular-nums text-ink">
                        {{ isset($block['gross']) && $block['gross'] !== null ? \App\Support\GbpFeeCharge::formatGbp($block['gross']) : '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Concession (amount)</dt>
                    <dd class="mt-1 font-mono font-semibold tabular-nums text-ink">
                        @if (isset($block['discount']) && $block['discount'] !== null && (float) $block['discount'] > 0)
                            @concession($block['discount'], $block['gross'] ?? null)
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Concession (% of list)</dt>
                    <dd class="mt-1 font-mono font-semibold tabular-nums text-ink">
                        {{ isset($block['concession_pct']) && $block['concession_pct'] !== null ? (int) round((float) $block['concession_pct']).' %' : '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Final semester fee</dt>
                    <dd class="mt-1 font-mono text-base font-bold tabular-nums text-ink">
                        {{ isset($block['final']) && $block['final'] !== null ? \App\Support\GbpFeeCharge::formatGbp($block['final']) : '—' }}
                    </dd>
                </div>
            </dl>

            @php
                $installmentRows = is_array($block['installments'] ?? null) ? $block['installments'] : [];
                $hasDueInstallments = collect($installmentRows)->contains(
                    fn (mixed $row): bool => is_array($row) && (float) ($row['amount'] ?? 0) > 0,
                );
                $finalFee = isset($block['final']) && $block['final'] !== null ? (float) $block['final'] : null;
            @endphp
            @if ($hasDueInstallments)
                <ul class="mt-2 divide-y divide-border/70 rounded-xl border border-border bg-surface-muted/30">
                    @foreach ($installmentRows as $row)
                        <li class="flex flex-wrap items-baseline justify-between gap-3 px-3 py-2.5 text-sm">
                            <span class="font-medium text-ink">{{ $row['title'] ?? '—' }}</span>
                            <span class="font-mono font-semibold tabular-nums text-ink">{{ \App\Support\GbpFeeCharge::formatGbp((float) ($row['amount'] ?? 0)) }}</span>
                        </li>
                    @endforeach
                </ul>
            @elseif ($finalFee !== null && $finalFee <= 0 && ($block['gross'] ?? null) !== null && (float) $block['gross'] > 0)
                <p class="mt-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-950">
                    100% concession — no installment amounts due.
                </p>
            @endif
        @endforeach
    </x-lms.data-shell>
@elseif ($showEmpty)
    <x-lms.data-shell :title="$shellTitle">
        <p class="text-sm text-ink-muted">No semester tuition installments are on the fee ledger for this placement yet.</p>
    </x-lms.data-shell>
@endif
