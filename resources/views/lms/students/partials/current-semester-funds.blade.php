@php
    /** @var array<string, mixed>|null $summary */
    $summary = $summary ?? null;
    $funds = is_array($summary) ? ($summary['funds'] ?? []) : [];
@endphp
@if (is_array($summary))
    <x-lms.data-shell title="Current semester funds">
        @if (($summary['heading'] ?? '') !== '')
            <p class="mb-4 text-sm text-ink-muted">{{ $summary['heading'] }}</p>
        @endif
        @if ($funds !== [])
            <ul class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-surface-muted/20">
                @foreach ($funds as $fund)
                    <li class="flex flex-wrap items-baseline justify-between gap-3 px-4 py-3 text-sm">
                        <span class="font-medium text-ink">{{ $fund['name'] ?? 'Fund' }}</span>
                        <span class="font-mono font-semibold tabular-nums text-ink">@money((float) ($fund['amount'] ?? 0))</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 grid gap-3 border-t border-border pt-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Total funds</dt>
                    <dd class="mt-1 font-mono text-base font-bold tabular-nums text-ink">@money((float) ($summary['total_funds'] ?? 0))</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Outstanding balance</dt>
                    <dd class="mt-1 font-mono text-base font-bold tabular-nums text-amber-950">
                        @if (($summary['has_charges'] ?? false) || ($summary['balance'] ?? 0) != 0)
                            @money((float) ($summary['balance'] ?? 0))
                        @else
                            <span class="text-ink-muted">—</span>
                        @endif
                    </dd>
                </div>
            </dl>
        @else
            <p class="text-sm text-ink-muted">No semester fund charges posted for this enrollment yet.</p>
        @endif
    </x-lms.data-shell>
@endif
