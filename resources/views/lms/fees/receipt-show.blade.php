@extends('layouts.app')
@section('title', 'Receipt '.$payment->receipt_no.' — '.$receiptInstituteName)
@section('heading', 'Receipt')
@push('styles')
    @include('lms.fees.partials.receipt-print-styles')
@endpush
@section('content')
    <div class="receipt-print-embed">
        @include('lms.fees.partials.receipt-print-sheet')
    </div>

    <div class="receipt-screen-only">
    @include('lms.partials.flash-alerts')

    @php
        $receiptLogoUrl = \App\Support\InstituteBranding::collegeReceiptPrintLogoAssetUrl();
        $receiptStampUrl = \App\Support\InstituteBranding::receiptStampAssetUrl();
        $studentPhoto = $payment->student?->picturePublicUrl();
        $roll = \App\Support\StudentRoll::displayOrNull(
            $payment->student?->currentEnrollment?->roll_no ?? $payment->enrollment?->roll_no
        );
        $methodLabel = \App\Support\FeePaymentMethod::label($payment->method);
        $paidOnLabel = '—';
        if ($payment->paid_on !== null) {
            $paidOn = \App\Support\LmsDate::toCarbon($payment->paid_on);
            if ($paidOn !== null) {
                $paidOnLabel = $paidOn->displayDate();
            }
        }
    @endphp

    <div class="no-print mb-6 flex flex-wrap items-center gap-3">
        <a href="{{ route('students.fee-record.print', $payment->student) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Fee ledger</a>
        <a href="{{ route('fees.receipts.history', ['receipt_no' => $payment->receipt_no]) }}" class="text-sm font-semibold text-ink-muted hover:text-ink">All receipts</a>
        <button type="button" onclick="window.print()" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:bg-surface-muted">Print receipt</button>
        @if ($payment->voided_at)
            <span class="rounded-lg bg-red-50 px-3 py-1 text-xs font-semibold text-red-800">Voided @date($payment->voided_at)</span>
        @else
            <a href="{{ route('fees.void-receipt', ['student_id' => $payment->student_id, 'receipt_no' => $payment->receipt_no]) }}" class="text-sm font-semibold text-red-700 hover:text-red-900">Void this receipt…</a>
        @endif
    </div>

    @include('lms.fees.partials.open-receipt-print-tab')

    <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl border border-border bg-surface shadow-card print:shadow-none print:border-0">
        <div class="grid grid-cols-1 gap-0 lg:grid-cols-12 lg:items-start">
            <div class="min-w-0 border-b border-border bg-gradient-to-br from-surface-muted/90 to-surface p-6 sm:p-8 lg:col-span-4 lg:border-b-0 lg:border-r lg:border-border">
                <div class="mt-4 flex flex-col items-center text-center sm:flex-row sm:items-start sm:text-left">
                    @if ($studentPhoto)
                        <img src="{{ $studentPhoto }}" alt="" class="h-28 w-28 shrink-0 rounded-2xl border-2 border-border object-cover shadow-sm sm:mr-5">
                    @else
                        <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-2xl border-2 border-dashed border-border bg-surface-muted/50 text-xs font-medium text-ink-muted sm:mr-5">No photo</div>
                    @endif
                    <div class="mt-4 min-w-0 sm:mt-0">
                        <h2 class="text-lg font-bold text-ink">{{ $payment->student?->full_name }}</h2>
                        @if ($roll)
                            <p class="mt-1 font-mono text-sm text-ink">Roll: {{ $roll }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="relative z-0 min-w-0 p-6 sm:p-8 lg:col-span-5">
                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-accent">Fee receipt</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Payment received</h1>

                <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-border/80 bg-surface-muted/30 px-4 py-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">Receipt no.</dt>
                        <dd class="mt-1 font-mono text-lg font-bold tabular-nums text-ink">{{ $payment->receipt_no }}</dd>
                    </div>
                    <div class="rounded-xl border border-border/80 bg-surface-muted/30 px-4 py-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">Paid on</dt>
                        <dd class="mt-1 text-base font-semibold text-ink">{{ $paidOnLabel }}</dd>
                    </div>
                    <div class="rounded-xl border border-border/80 bg-surface-muted/30 px-4 py-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">Method</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $methodLabel }}</dd>
                    </div>
                    <div class="rounded-xl border border-border/80 bg-surface-muted/30 px-4 py-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">Total</dt>
                        <dd class="mt-1 font-mono text-lg font-bold tabular-nums text-accent">
                            @if ($payment->hasGbpConversion())
                                <span class="block">{{ \App\Support\GbpFeeCharge::formatGbpExact($payment->gbpEquivalentAmount()) }}</span>
                            @endif
                            {{ \App\Support\GbpFeeCharge::formatPkr($payment->amount) }}
                        </dd>
                        @if ($payment->hasGbpConversion())
                            <p class="mt-1 text-xs text-ink-muted">1 GBP = {{ \App\Support\GbpFeeCharge::formatRate($payment->gbp_rate_pkr) }} PKR</p>
                        @endif
                    </div>
                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/60 px-4 py-3 sm:col-span-2">
                        <dt class="text-[10px] font-bold uppercase tracking-wide text-amber-900/80">Pending dues</dt>
                        <dd class="mt-1 font-mono text-lg font-bold tabular-nums text-amber-950">{{ \App\Support\MoneyAmount::formatMoneyDisplay($receiptPendingTotal ?? 0) }}</dd>
                    </div>
                </dl>

                <div class="mt-6 rounded-xl border border-border bg-surface px-4 py-3 text-sm">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">Generated by</p>
                    <p class="mt-1 font-semibold text-ink">{{ $receiptIssuerName ?? '—' }}</p>
                </div>

                @if ($payment->notes)
                    <div class="mt-4 rounded-xl border border-dashed border-border px-4 py-3 text-sm text-ink-muted">
                        <span class="font-semibold text-ink">Notes:</span> {{ $payment->notes }}
                    </div>
                @endif
            </div>

            <div class="relative z-0 flex min-w-0 flex-col items-center justify-start gap-6 border-t border-border bg-gradient-to-b from-accent/5 to-surface p-6 sm:p-8 lg:col-span-3 lg:border-l lg:border-t-0 lg:border-border">
                <div class="w-full text-center lg:w-full">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink-muted">{{ $receiptInstituteName }}</p>
                    @if ($receiptLogoUrl)
                        <div class="mt-5 flex justify-center rounded-2xl border border-border bg-white p-4 shadow-sm">
                            <img src="{{ $receiptLogoUrl }}" alt="{{ $receiptInstituteName }}" class="max-h-32 w-auto max-w-full object-contain sm:max-w-[220px]">
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($receiptStampUrl)
            <div class="flex flex-wrap items-end justify-between gap-6 border-t border-border px-6 py-6 sm:px-10">
                <div class="text-xs text-ink-muted">
                    <p class="font-semibold uppercase tracking-wide">Official stamp</p>
                </div>
                <div class="flex-shrink-0">
                    <img src="{{ $receiptStampUrl }}" alt="" class="max-h-28 w-auto max-w-[200px] object-contain opacity-90">
                </div>
            </div>
        @endif

        <div class="border-t border-border px-6 py-8 sm:px-10">
            <h2 class="mb-4 text-xs font-bold uppercase tracking-wider text-ink-muted">Applied to fee lines</h2>
            <div class="overflow-x-auto rounded-2xl border border-border bg-surface shadow-inner">
                <table class="w-full min-w-[480px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-surface-muted/80 text-[10px] font-bold uppercase tracking-wide text-ink-muted">
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-right">This receipt</th>
                            @if (! $payment->voided_at)
                                <th class="no-print px-4 py-3 text-right">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        @forelse ($payment->allocations as $alloc)
                            @php
                                $ch = $alloc->charge;
                                $isFine = $ch && (string) ($ch->source ?? '') === 'fine';
                                $isFund = $ch && ! $isFine && ($ch->fee_fund_id !== null || str_contains((string) $ch->source, 'fund'));
                                $src = (string) ($ch->source ?? '');
                                $isInst = $ch && ! $isFund && ! $isFine && (str_contains($src, 'installment') || $src === 'semester_installment');
                                $tag = $isFine ? 'Fine' : ($isFund ? 'Fund' : ($isInst ? 'Semester installment' : 'Semester fee'));
                                $tagClass = $isFine ? 'bg-rose-100 text-rose-900' : ($isFund ? 'bg-amber-100 text-amber-900' : ($isInst ? 'bg-sky-100 text-sky-950' : 'bg-slate-100 text-slate-800'));
                                $displayTitle = \App\Support\FeeChargeLabel::displayTitle(trim((string) ($ch?->title ?? '')));
                                $allocAmountLabel = \App\Support\GbpFeeCharge::formatChargeAmount($ch, $alloc->amount, \App\Support\GbpFeeCharge::parseRate($payment->gbp_rate_pkr));
                            @endphp
                            <tr class="hover:bg-surface-muted/30">
                                <td class="px-4 py-3">
                                    <span class="mr-2 inline-flex rounded-md px-2 py-0.5 text-[10px] font-bold {{ $tagClass }}">{{ $tag }}</span>
                                    <span class="font-medium text-ink">{{ $displayTitle !== '' ? $displayTitle : 'Charge #'.$alloc->charge_id }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-base font-bold tabular-nums text-ink">{{ $allocAmountLabel }}</td>
                                @if (! $payment->voided_at)
                                    <td class="no-print px-4 py-3 text-right">
                                        @if ($isFine)
                                            <form
                                                method="post"
                                                action="{{ route('fees.receipts.remove-fine', [$payment, $alloc]) }}"
                                                class="inline"
                                                onsubmit="return confirm('Remove this fine from the receipt?');"
                                            >
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-red-700 hover:text-red-900">Remove fine</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $payment->voided_at ? 2 : 3 }}" class="px-4 py-8 text-center text-ink-muted">No allocations recorded for this receipt.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-ink bg-ink text-white">
                            <th class="px-4 py-4 text-left text-xs font-bold uppercase tracking-wide">Total received</th>
                            <th class="px-4 py-4 text-right font-mono text-lg font-extrabold tabular-nums">
                                @if ($payment->hasGbpConversion())
                                    <span class="block text-sm font-bold">{{ \App\Support\GbpFeeCharge::formatGbpExact($payment->gbpEquivalentAmount()) }}</span>
                                @endif
                                {{ \App\Support\GbpFeeCharge::formatPkr($payment->amount) }}
                            </th>
                            @if (! $payment->voided_at)
                                <th class="no-print"></th>
                            @endif
                        </tr>
                        <tr class="border-t border-amber-200 bg-amber-50/90 text-amber-950">
                            <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide">Pending dues (balance)</th>
                            <th class="px-4 py-3 text-right font-mono text-base font-extrabold tabular-nums">{{ \App\Support\MoneyAmount::formatMoneyDisplay($receiptPendingTotal ?? 0) }}</th>
                            @if (! $payment->voided_at)
                                <th class="no-print"></th>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    @if (! $payment->voided_at)
        @include('lms.fees.partials.receipt-add-fine', ['payment' => $payment])
    @endif
    </div>
@endsection
