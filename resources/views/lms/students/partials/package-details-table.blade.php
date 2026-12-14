@php
    /** @var list<array{semester: string, total_fee: ?float, concession: ?float, final_fee: ?float}> $packageDetailsRows */
    $packageDetailsRows = $packageDetailsRows ?? [];
    $forPrint = (bool) ($forPrint ?? false);
    $portal = (bool) ($portal ?? false);
@endphp
<table @class([
    'sum-table package-details-table' => $forPrint,
    'fee-ledger-footer-table fee-ledger-footer-table--package-grid w-full border-collapse' => ! $forPrint && ! $portal,
    'w-full border-collapse text-sm' => $portal,
])>
    <thead>
        <tr @class(['border-b border-border bg-surface-muted/50' => ! $forPrint && ! $portal])>
            <th @class([
                'bg-surface-muted/30 px-4 py-3 text-left font-semibold text-ink sm:px-5' => $portal,
            ])>Semester</th>
            <th @class([
                'bg-surface-muted/30 px-4 py-3 text-left font-semibold text-ink sm:px-5' => $portal,
            ])>Total fee</th>
            <th @class([
                'bg-surface-muted/30 px-4 py-3 text-left font-semibold text-ink sm:px-5' => $portal,
            ])>Concession</th>
            <th @class([
                'bg-surface-muted/30 px-4 py-3 text-left font-semibold text-ink sm:px-5' => $portal,
            ])>Final fee</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($packageDetailsRows as $row)
            <tr @class(['border-b border-border last:border-b-0' => ! $forPrint && ! $portal, 'border-b border-border/80 last:border-b-0' => $portal])>
                <td @class(['px-4 py-3 text-left font-medium text-ink sm:px-5' => $portal])>{{ $row['semester'] ?? '—' }}</td>
                <td @class(['px-4 py-3 text-right font-mono font-semibold tabular-nums text-ink sm:px-5' => $portal])>
                    {{ ($row['total_fee'] ?? null) !== null ? \App\Support\MoneyAmount::formatMoneyDisplay($row['total_fee']) : '—' }}
                </td>
                <td @class(['px-4 py-3 text-right font-mono tabular-nums text-ink sm:px-5' => $portal])>
                    @concession($row['concession'] ?? null, $row['total_fee'] ?? null)
                </td>
                <td @class(['px-4 py-3 text-right font-mono font-bold tabular-nums text-ink sm:px-5' => $portal])>
                    {{ ($row['final_fee'] ?? null) !== null ? \App\Support\MoneyAmount::formatMoneyDisplay($row['final_fee']) : '—' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" @class(['px-4 py-3 text-center text-ink-muted sm:px-5' => $portal])>—</td>
            </tr>
        @endforelse
    </tbody>
</table>
