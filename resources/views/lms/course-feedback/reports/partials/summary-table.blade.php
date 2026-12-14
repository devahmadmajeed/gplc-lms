@php
    /** @var array<string, int> $summary */
    $summary = $summary ?? [];
    $scale = $scale ?? [];
    $colors = $colors ?? [];
    $total = (int) ($total ?? array_sum($summary));
    $title = $title ?? 'Summary';
@endphp

<div class="overflow-x-auto rounded-xl border border-border">
    <p class="border-b border-border bg-surface-muted/40 px-4 py-2.5 text-sm font-semibold text-ink">{{ $title }}</p>
    <table class="w-full min-w-[560px] text-left text-sm">
        <thead class="border-b border-border text-xs font-semibold uppercase tracking-wide text-ink-muted">
            <tr>
                @foreach ($scale as $code => $label)
                    <th class="px-3 py-2.5">
                        <span class="inline-flex items-center gap-1.5 normal-case tracking-normal">
                            <span class="h-2 w-2 rounded-full" style="background: {{ $colors[$code] ?? '#94a3b8' }}"></span>
                            {{ $label }}
                        </span>
                    </th>
                @endforeach
                <th class="px-3 py-2.5 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($scale as $code => $label)
                    <td class="px-3 py-3 tabular-nums font-semibold text-ink">{{ (int) ($summary[$code] ?? 0) }}</td>
                @endforeach
                <td class="px-3 py-3 text-right tabular-nums font-semibold text-ink">{{ $total }}</td>
            </tr>
        </tbody>
    </table>
</div>
