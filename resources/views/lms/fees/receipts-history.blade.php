@extends('layouts.app')
@section('title', 'Receipts history — '.config('app.name'))
@section('heading', 'Receipts history')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6">
        <a href="{{ route('fees.receipts') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Record payment</a>
    </div>

    <x-lms.data-shell title="Search receipts">
        <form method="get" action="{{ route('fees.receipts.history') }}" class="grid gap-4 sm:grid-cols-6 sm:items-end">
            <label class="sm:col-span-4">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Receipt number</span>
                <input
                    type="search"
                    name="receipt_no"
                    value="{{ $receiptNo }}"
                    placeholder="e.g. RCP-20260505-AB12C"
                    class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                >
            </label>
            <button class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Search</button>
            <a href="{{ route('fees.receipts.history') }}" class="rounded-xl border border-border px-4 py-2.5 text-center text-sm font-semibold text-ink-muted hover:bg-surface-muted">Clear</a>
        </form>
    </x-lms.data-shell>

    <x-lms.data-shell title="All receipts" class="mt-8">
        <div class="overflow-x-auto rounded-xl border border-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-border bg-surface-muted/70 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                        <th class="px-3 py-2">Receipt</th>
                        <th class="px-3 py-2">Student</th>
                        <th class="px-3 py-2">Semester</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2 text-right">Amount</th>
                        <th class="px-3 py-2">Method</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/70">
                    @forelse ($payments as $payment)
                        @php
                            $semLine = $payment->enrollment?->batch?->displayLabel()
                                ?? $payment->student?->currentEnrollment?->batch?->displayLabel()
                                ?? '—';
                        @endphp
                        <tr class="hover:bg-surface-muted/40">
                            <td class="px-3 py-2.5">
                                <a href="{{ route('fees.receipts.show', $payment) }}" class="font-semibold text-accent hover:text-accent-hover">{{ $payment->receipt_no }}</a>
                                <a href="{{ route('fees.receipts.print', $payment) }}" target="_blank" rel="noopener noreferrer" class="ml-2 text-xs font-medium text-ink-muted hover:text-ink">Print</a>
                                @if ($payment->voided_at)
                                    <span class="ml-2 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-800">VOID</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">{{ $payment->student->full_name }}</td>
                            <td class="max-w-[14rem] truncate px-3 py-2.5 text-xs text-ink-muted" title="{{ $semLine }}">{{ $semLine }}</td>
                            <td class="px-3 py-2.5 text-ink-muted">@date($payment->paid_on)</td>
                            <td class="px-3 py-2.5 text-right font-mono font-semibold tabular-nums">
                                @if ($payment->hasGbpConversion())
                                    <span class="block text-xs font-semibold text-ink-muted">{{ \App\Support\GbpFeeCharge::formatGbpExact($payment->gbpEquivalentAmount()) }}</span>
                                @endif
                                {{ \App\Support\GbpFeeCharge::formatPkr($payment->amount) }}
                            </td>
                            <td class="px-3 py-2.5 text-ink-muted">{{ \App\Support\FeePaymentMethod::label($payment->method) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-ink-muted">No receipts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    </x-lms.data-shell>
@endsection
