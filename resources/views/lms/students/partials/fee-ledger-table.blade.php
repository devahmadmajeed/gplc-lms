{{-- Expects $rows: list of ledger row arrays from StudentController::buildLedgerRows; optional $forPrint suppresses links; $suppressReceiptLinks shows receipt # as text (e.g. student portal). --}}
@php
    $forPrint = $forPrint ?? false;
    $suppressReceiptLinks = $suppressReceiptLinks ?? false;
    $allowFundActions = $allowFundActions ?? false;
    $showSectionTotals = $showSectionTotals ?? false;
    $student = $student ?? null;
    $showFundActionCol = ! $forPrint && $allowFundActions && $student;
    $leadingColSpan = $forPrint ? 3 : 4;
    $tableColSpan = $forPrint ? 6 : 7;
    $totalDue = 0.0;
    $totalReceived = 0.0;
    $totalBalance = 0.0;
    if ($showSectionTotals && $rows !== []) {
        foreach ($rows as $row) {
            if (($row['kind'] ?? '') === 'charge') {
                $totalDue += (float) ($row['due_amount'] ?? 0);
            }
            $totalReceived += (float) ($row['received_amount'] ?? 0);
        }
        $lastRow = $rows[array_key_last($rows)];
        $totalBalance = (float) ($lastRow['balance'] ?? ($totalDue - $totalReceived));
    }
    if ($showFundActionCol) {
        $tableColSpan++;
    }
    $headCell = $forPrint
        ? ''
        : 'whitespace-nowrap px-4 py-3.5 text-[15px] font-bold uppercase tracking-wide text-ink';
    $bodyCell = $forPrint
        ? ''
        : 'whitespace-nowrap px-4 py-3.5 text-base font-semibold text-ink';
    $bodyCellWrap = $forPrint
        ? 'desc'
        : 'px-4 py-3.5 text-base font-semibold text-ink';
    $numCell = $forPrint
        ? 'num'
        : 'whitespace-nowrap px-4 py-3.5 text-right text-base font-semibold tabular-nums text-ink';
    $monoCell = $forPrint ? 'mono' : '';
    $badgeSize = $badgeSize ?? ($forPrint ? 'text-xs' : 'text-sm');
    $columnWidths = $forPrint
        ? ['12%', '28%', '12%', '16%', '16%', '16%']
        : ($showFundActionCol
            ? ['9%', '9%', '28%', '11%', '11%', '11%', '10%', '11%']
            : ['10%', '10%', '34%', '12%', '12%', '12%', '10%']);
@endphp
<table @class([
    'w-full border-collapse text-left',
    'text-sm' => $forPrint,
    'ledger-print-table' => $forPrint,
    'fee-ledger-screen-table' => ! $forPrint,
])>
    <colgroup>
        @foreach ($columnWidths as $width)
            <col style="width: {{ $width }}">
        @endforeach
    </colgroup>
    <thead>
        <tr @class([
            'border-b border-border bg-surface-muted/80 text-[11px] font-semibold uppercase tracking-wider text-ink-muted' => $forPrint,
            'border-b-2 border-border bg-surface-muted text-ink' => ! $forPrint,
        ])>
            @if (! $forPrint)
                <th class="{{ $headCell }}">Type</th>
            @endif
            <th class="{{ $headCell }}">Date</th>
            <th class="{{ $headCell }}">Description</th>
            <th class="{{ $headCell }}">Receipt #</th>
            <th class="{{ $headCell }} num text-right" title="On a charge: amount billed. On a payment: balance still due on that fee line after this receipt.">Due</th>
            <th class="{{ $headCell }} num text-right">Received</th>
            <th class="{{ $headCell }} num text-right" title="Running balance after this line">Balance</th>
            @if ($showFundActionCol)
                <th class="{{ $headCell }} text-right">Fund</th>
            @endif
        </tr>
    </thead>
    <tbody @class([
        'divide-y divide-border/70' => $forPrint,
    ])>
        @forelse ($rows as $row)
            @php
                $isCharge = ($row['kind'] ?? '') === 'charge';
                $isReceipt = str_starts_with((string) ($row['kind'] ?? ''), 'receipt');
                $lineType = $row['line_type'] ?? '—';
                $isFine = $lineType === 'Fine';
                $isFineReceipt = $isFine && $isReceipt;
                $receivedAmount = (float) ($row['received_amount'] ?? 0);
                $typeClass = match (true) {
                    $isFineReceipt => 'bg-rose-100 text-rose-900',
                    $lineType === 'Fund' => 'bg-amber-100 text-amber-950',
                    $lineType === 'Semester installment' => 'bg-sky-100 text-sky-950',
                    $lineType === 'Semester fee' => 'bg-slate-100 text-slate-800',
                    $lineType === 'Fine' => 'bg-slate-100 text-slate-800',
                    default => 'bg-surface-muted text-ink',
                };
            @endphp
            <tr @class([
                'bg-surface',
                'bg-rose-50/60' => $isFineReceipt && ! $forPrint,
                'fee-ledger-row--fine' => $isFineReceipt && $forPrint,
                'bg-emerald-50/50' => $isReceipt && ! $isFine,
                'hover:bg-surface-muted/40' => ! $forPrint && ! $isFineReceipt,
                'hover:bg-rose-50/80' => ! $forPrint && $isFineReceipt,
            ])>
                @if (! $forPrint)
                    <td class="{{ $bodyCell }}">
                        <span class="rounded-md px-2.5 py-1 {{ $badgeSize }} font-semibold tracking-wide {{ $typeClass }}">{{ $lineType }}</span>
                    </td>
                @endif
                <td class="{{ $bodyCell }} {{ $monoCell }}">
                    @date($row['date'] ?? null)
                </td>
                <td class="{{ $bodyCellWrap }} fee-ledger-col-desc">
                    {{ $row['description'] }}
                </td>
                <td class="{{ $bodyCell }} {{ $monoCell }}">
                    @if (! empty($row['payment_id']) && ! empty($row['receipt']))
                        @if ($forPrint || $suppressReceiptLinks)
                            <span>{{ $row['receipt'] }}</span>
                        @else
                            <a href="{{ route('fees.receipts.print', $row['payment_id']) }}" target="_blank" rel="noopener noreferrer" class="font-normal text-accent hover:text-accent-hover no-underline print:text-ink print:no-underline">
                                {{ $row['receipt'] }}
                            </a>
                        @endif
                    @else
                        <span @class(['text-ink-muted' => ! $forPrint])>—</span>
                    @endif
                </td>
                <td class="{{ $numCell }}">
                    @if ($row['display_due'] === null)
                        <span @class(['text-ink-muted' => ! $forPrint])>—</span>
                    @else
                        @money((float) $row['display_due'])
                    @endif
                </td>
                <td @class([
                    $numCell,
                    'fee-ledger-received--bold' => $receivedAmount > 0,
                    'text-rose-800' => $isFineReceipt && ! $forPrint,
                    'text-emerald-800' => $isReceipt && ! $isFine && ! $forPrint,
                ])>
                    @money($row['received_amount'])
                </td>
                <td class="{{ $numCell }}">
                    @money($row['balance'] ?? 0.0)
                </td>
                @if ($showFundActionCol)
                    <td class="align-top px-3 py-2.5 text-right text-xs">
                        @php
                            $fundChargePaid = (float) ($row['charge_paid_amount'] ?? 0);
                            $fundChargeRemaining = (float) ($row['charge_remaining'] ?? (float) $row['due_amount']);
                            $fundAmountEditable = $fundChargeRemaining > 0.009;
                            $fundEditAmount = (float) $row['due_amount'];
                        @endphp
                        @if ($isCharge && $lineType === 'Fund' && ! empty($row['charge_id']))
                            <details class="text-left">
                                <summary class="cursor-pointer list-none font-semibold text-accent hover:text-accent-hover [&::-webkit-details-marker]:hidden">
                                    Edit
                                </summary>
                                <form
                                    class="mt-2 w-[11rem] space-y-2 rounded-lg border border-border bg-surface-muted/50 p-2 shadow-sm"
                                    method="post"
                                    action="{{ route('students.fee-charges.update', [$student, $row['charge_id']]) }}"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="amount_basis" value="total">
                                    @if ($fundAmountEditable)
                                        <label class="block text-[10px] font-medium text-ink-muted">
                                            Fund amount
                                            <input
                                                type="text"
                                                name="amount"
                                                value="{{ (string) (int) round($fundEditAmount) }}"
                                                class="mt-0.5 w-full rounded-md border border-border bg-surface px-2 py-1 font-mono text-xs text-ink"
                                                required
                                            />
                                        </label>
                                        @if ($fundChargePaid > 0)
                                            <p class="text-[10px] leading-snug text-ink-muted">
                                                Min @money($fundChargePaid) (already paid). Due = fund amount − paid.
                                            </p>
                                        @endif
                                    @else
                                        <input type="hidden" name="amount" value="{{ (string) (int) round($fundEditAmount) }}">
                                        <div class="block text-[10px] font-medium text-ink-muted">
                                            Fund amount
                                            <div class="mt-0.5 rounded-md border border-border bg-surface-muted/60 px-2 py-1 font-mono text-xs text-ink">@money($fundEditAmount)</div>
                                        </div>
                                        <p class="text-[10px] leading-snug text-ink-muted">Fully paid — only the due date can be changed.</p>
                                    @endif
                                    <label class="block text-[10px] font-medium text-ink-muted">
                                        Due date
                                        <input
                                            type="date"
                                            name="due_on"
                                            value="{{ optional($row['date'])->format('Y-m-d') ?: now()->toDateString() }}"
                                            class="mt-0.5 w-full rounded-md border border-border bg-surface px-2 py-1 font-mono text-xs text-ink"
                                        />
                                    </label>
                                    <button type="submit" class="w-full rounded-md bg-accent py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                                        Save
                                    </button>
                                </form>
                            </details>
                            @if ($fundChargePaid <= 0.009)
                                <form
                                    method="post"
                                    action="{{ route('students.fee-charges.destroy', [$student, $row['charge_id']]) }}"
                                    class="mt-2"
                                    onsubmit="return confirm('Remove this fund charge from the ledger?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Delete</button>
                                </form>
                            @endif
                        @else
                            <span class="text-ink-muted">—</span>
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $tableColSpan }}" class="px-3 py-10 text-center text-sm text-ink-muted">
                    No charges or receipts recorded for this semester yet.
                </td>
            </tr>
        @endforelse
    </tbody>
    @if ($showSectionTotals && $rows !== [])
        <tfoot>
            <tr class="fee-ledger-section-totals-row">
                <td colspan="{{ $leadingColSpan }}" @class([
                    'fee-ledger-section-totals-label' => ! $forPrint,
                    '' => $forPrint,
                ])>
                    @unless ($forPrint)
                        <span class="text-[15px] font-bold uppercase tracking-wide text-ink-muted">Total</span>
                    @endunless
                </td>
                <td class="fee-ledger-total-box fee-ledger-total-box--due">
                    <span class="fee-ledger-total-box__label">Due</span>
                    <span class="fee-ledger-total-box__amount">@money($totalDue)</span>
                </td>
                <td class="fee-ledger-total-box fee-ledger-total-box--received">
                    <span class="fee-ledger-total-box__label">Received</span>
                    <span class="fee-ledger-total-box__amount">@money($totalReceived)</span>
                </td>
                <td class="fee-ledger-total-box fee-ledger-total-box--balance">
                    <span class="fee-ledger-total-box__label">Balance</span>
                    <span class="fee-ledger-total-box__amount">@money($totalBalance)</span>
                </td>
                @if ($showFundActionCol)
                    <td></td>
                @endif
            </tr>
        </tfoot>
    @endif
</table>
