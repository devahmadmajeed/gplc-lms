@extends('layouts.app')
@section('title', 'Void discount — '.config('app.name'))
@section('heading', 'Void discount')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Search tuition discounts">
        <form method="get" action="{{ route('fees.void-discount') }}" class="flex flex-wrap items-end gap-3">
            <label class="block min-w-[16rem] flex-1">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $searchQ }}"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    placeholder="Search by name or admission no…"
                    autofocus
                >
            </label>
            <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Search</button>
            @if ($searchQ !== '')
                <a href="{{ route('fees.void-discount') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink-muted hover:text-ink">Clear</a>
            @endif
        </form>
    </x-lms.data-shell>

    <x-lms.data-shell title="Applied tuition discounts" class="mt-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-4">Date</th>
                        <th class="pb-2 pr-4">Student</th>
                        <th class="pb-2 pr-4">Placement</th>
                        <th class="pb-2 pr-4">Discount</th>
                        <th class="pb-2 pr-4">Reason</th>
                        <th class="pb-2 pr-4">Status</th>
                        <th class="pb-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($discountEntries as $entry)
                        @php
                            $meta = is_array($entry->meta) ? $entry->meta : [];
                            $voided = ! empty($meta['voided_at']);
                            $isRevision = $entry->entry_type === 'discount_revision';
                            $appliedAmount = (float) ($meta['applied_amount'] ?? 0);
                            $appliedPercent = $meta['applied_percentage'] ?? null;
                            if ($isRevision) {
                                $newDiscountCents = (int) ($meta['new_discount_cents'] ?? 0);
                                $oldDiscountCents = (int) ($meta['old_discount_cents'] ?? 0);
                                $appliedAmount = $newDiscountCents > 0
                                    ? (float) \App\Support\MoneyAmount::centsToDecimal($newDiscountCents)
                                    : 0.0;
                            }
                            $reason = trim((string) ($meta['reason'] ?? ''));
                            $placement = trim((string) ($entry->description ?? ''));
                            if (str_starts_with(strtolower($placement), 'tuition discount applied for ')) {
                                $placement = substr($placement, strlen('Tuition discount applied for '));
                            } elseif (str_starts_with(strtolower($placement), 'semester discount revised for ')) {
                                $placement = substr($placement, strlen('Semester discount revised for '));
                            }
                        @endphp
                        <tr class="border-b border-border/70">
                            <td class="py-2.5 pr-4 whitespace-nowrap">@datetime($entry->occurred_at)</td>
                            <td class="py-2.5 pr-4 font-semibold text-ink">{{ $entry->student?->full_name ?? '—' }}</td>
                            <td class="py-2.5 pr-4 text-ink-muted">{{ $placement !== '' ? $placement : '—' }}</td>
                            <td class="py-2.5 pr-4 font-mono font-semibold tabular-nums text-ink">
                                {{ \App\Support\MoneyAmount::formatMoneyDisplay($appliedAmount) }}
                                @if ($appliedPercent !== null)
                                    <span class="text-xs font-normal text-ink-muted">({{ number_format((float) $appliedPercent, 2) }}%)</span>
                                @endif
                                @if ($isRevision)
                                    <span class="ml-1 rounded-full bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-sky-800">Revised</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-4 max-w-[14rem] text-ink-muted">{{ $reason !== '' ? $reason : '—' }}</td>
                            <td class="py-2.5 pr-4">
                                @if ($voided)
                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">Voided</span>
                                @else
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Active</span>
                                @endif
                            </td>
                            <td class="py-2.5 text-right">
                                @if (! $voided)
                                    <form method="post" action="{{ route('fees.void-discount.store') }}" class="inline-flex flex-wrap items-center justify-end gap-2">
                                        @csrf
                                        <input type="hidden" name="ledger_entry_id" value="{{ $entry->id }}">
                                        <input type="text" name="reason" class="min-w-[10rem] rounded-lg border border-border px-2 py-1.5 text-xs" placeholder="Void reason (optional)">
                                        <button type="submit" class="rounded-lg border border-red-300 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Void discount</button>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-muted">{{ $meta['void_reason'] ?? '' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-ink-muted">No tuition discounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $discountEntries->links() }}</div>
    </x-lms.data-shell>
@endsection
