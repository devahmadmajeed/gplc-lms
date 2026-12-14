@extends('layouts.app')
@section('title', 'Void receipt — '.config('app.name'))
@section('heading', 'Void receipt')
@section('content')
    @include('lms.partials.flash-alerts')

    <div
        x-data="voidReceiptSearch({
            lookupUrl: @js(route('fees.void-receipt.lookup')),
            receiptNo: @js(preg_replace('/\D+/', '', (string) request('receipt_no', ''))),
        })"
    >
        <x-lms.data-shell title="Void a receipt">
            <div class="flex justify-center py-1">
                <label class="w-full max-w-md">
                    <span class="mb-2 block text-center text-xs font-semibold uppercase tracking-wide text-ink-muted">Receipt number</span>
                    <div class="relative">
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            autocomplete="off"
                            class="w-full rounded-xl border border-border bg-surface px-4 py-3 text-center text-lg font-mono tracking-wider text-ink shadow-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                            placeholder="Enter receipt number…"
                            x-model="receiptNo"
                            @input="onInput()"
                            autofocus
                        >
                        <div
                            x-show="loading"
                            x-cloak
                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-muted"
                        >
                            <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        </div>
                    </div>
                </label>
            </div>
        </x-lms.data-shell>

        <x-lms.data-shell title="Receipt" class="mt-6" x-show="receipts.length > 0" x-cloak>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="pb-2 pr-4">Receipt</th>
                            <th class="pb-2 pr-4">Student</th>
                            <th class="pb-2 pr-4">Date</th>
                            <th class="pb-2 pr-4">Amount</th>
                            <th class="pb-2 pr-4">Status</th>
                            <th class="pb-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in receipts" :key="row.id">
                            <tr class="border-b border-border/70">
                                <td class="py-2 pr-4 font-mono" x-text="row.receipt_no"></td>
                                <td class="py-2 pr-4" x-text="row.student_name"></td>
                                <td class="py-2 pr-4" x-text="row.paid_on"></td>
                                <td class="py-2 pr-4 font-mono tabular-nums" x-text="row.amount"></td>
                                <td class="py-2 pr-4" x-text="row.voided ? 'Voided' : 'Active'"></td>
                                <td class="py-2 text-right">
                                    <template x-if="! row.voided">
                                        <form method="post" action="{{ route('fees.void-receipt.store') }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="payment_id" :value="row.id">
                                            <input type="text" name="reason" class="rounded border border-border px-2 py-1 text-xs" placeholder="Reason (optional)">
                                            <button type="submit" class="rounded border border-red-300 px-2 py-1 text-xs font-semibold text-red-700">Void</button>
                                        </form>
                                    </template>
                                    <template x-if="row.voided">
                                        <span class="text-xs text-ink-muted" x-text="row.void_reason || '—'"></span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                Search receipt, capture reason, reverse allocations and journal lines.
            </p>
        </x-lms.data-shell>

        <p
            x-show="receiptNo.trim() !== '' && !loading && receipts.length === 0"
            x-cloak
            class="mt-6 text-center text-sm text-ink-muted"
        >
            No receipt found for that number.
        </p>
    </div>
@endsection
