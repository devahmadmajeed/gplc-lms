@php
    $receiptLogoLeftUrl = \App\Support\InstituteBranding::receiptLogoLeftAssetUrl();
    $receiptLogoRightUrl = \App\Support\InstituteBranding::receiptLogoRightAssetUrl();
    $receiptInstitute = \App\Support\InstituteBranding::institute();
    $receiptInstituteName = filled($receiptInstitute?->brand_display_name)
        ? trim((string) $receiptInstitute->brand_display_name)
        : trim(preg_replace('/\s+/', ' ', preg_replace('/\bLMS\b/iu', '', (string) config('app.name')) ?? ''));
    $receiptStampUrl = \App\Support\InstituteBranding::receiptStampAssetUrl();
    $challanWatermarkLogoUrl = \App\Support\InstituteBranding::challanSheetLogoUrl();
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

    <div class="receipt-screen-wrap">
    <div class="receipt-screen-scale">
    <div class="receipt-page">
        <div class="receipt-sheet">
            <div class="receipt-body">
                <header class="receipt-header">
                    <div class="receipt-logos">
                        <div class="logo-left">
                            @if ($receiptLogoLeftUrl)
                                <img src="{{ $receiptLogoLeftUrl }}" alt="">
                            @endif
                        </div>
                        <div class="receipt-institute-center">
                            @if ($receiptInstituteName !== '')
                                <p class="receipt-institute-name">{{ $receiptInstituteName }}</p>
                            @endif
                        </div>
                        <div class="logo-right">
                            @if ($receiptLogoRightUrl)
                                <img src="{{ $receiptLogoRightUrl }}" alt="">
                            @endif
                        </div>
                    </div>

                    <div class="receipt-title-wrap">
                        <div class="receipt-title-rule receipt-title-rule--left" aria-hidden="true"></div>
                        <div class="receipt-title">
                            <h1>Fee Receipt</h1>
                        </div>
                        <div class="receipt-title-rule receipt-title-rule--right" aria-hidden="true"></div>
                    </div>

                    <div class="receipt-subhead">
                        <p class="receipt-subhead__part">
                            <span class="lbl">Date:</span>
                            <span class="val">{{ $paidOnLabel }}</span>
                        </p>
                        <p class="receipt-subhead__part">
                            <span class="lbl">Receipt No:</span>
                            <span class="val">{{ $payment->receipt_no }}</span>
                        </p>
                    </div>
                </header>

                <div class="meta-panel">
                    <div class="meta-grid">
                        <div class="meta-item">
                            <span class="lbl">Student</span>
                            <span class="val">{{ $payment->student?->full_name ?? '—' }}</span>
                        </div>
                        <div class="meta-item meta-item--offset">
                            <span class="lbl">Roll no</span>
                            <span class="val">{{ $roll ?? '—' }}</span>
                        </div>
                        <div class="meta-item class-line">
                            <span class="lbl">Class</span>
                            <span class="val">{{ $payment->enrollment?->batch?->displayLabel() ?? '—' }}</span>
                        </div>
                        <div class="meta-item meta-item--offset">
                            <span class="lbl">Method</span>
                            <span class="val">{{ $methodLabel }}</span>
                        </div>
                    </div>
                </div>

            </div>

            <div class="receipt-watermark-zone">
                <div class="payment-section">
                    <div class="payment-watermark" aria-hidden="true">
                        <img src="{{ $challanWatermarkLogoUrl }}" alt="">
                    </div>
                    <p class="section-heading">Payment details</p>
                    <div class="table-watermark-wrap">
                        <table class="lines">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th class="amount">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payment->allocations as $alloc)
                                    @php
                                        $charge = $alloc->charge;
                                        $desc = $charge
                                            ? \App\Support\FeeChargeLabel::receiptLineLabel($charge)
                                            : 'Charge #'.$alloc->charge_id;
                                    @endphp
                                    <tr>
                                        <td>{{ $desc }}</td>
                                        <td class="amount">{{ \App\Support\MoneyAmount::formatMoneyDisplay($alloc->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" style="color: var(--muted); font-style: italic;">No line items.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="total-row">
                                    <td class="label">Total received</td>
                                    <td class="amount">{{ \App\Support\MoneyAmount::formatMoneyDisplay($payment->amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="summary-strip">
                    <span class="summary-strip__label">Remaining Balance:</span>
                    <span class="summary-strip__amount">Rs.{{ \App\Support\MoneyAmount::formatMoneyDisplay($receiptPendingTotal ?? 0) }}/-</span>
                </div>

                @if ($payment->voided_at)
                    <div class="void">
                        VOID — {{ $payment->voided_at->displayDate() }}
                        @if ($payment->void_reason)
                            — {{ $payment->void_reason }}
                        @endif
                    </div>
                @endif

                @if ($payment->notes)
                    <div class="notes"><strong>Notes:</strong> {{ $payment->notes }}</div>
                @endif

            </div>

            <div class="receipt-signature-band">
                <div class="receipt-signatures">
                    <div class="receipt-footer-main">
                        <div class="footer-block">
                            <p class="caption">Generated by</p>
                            <p class="name">{{ $receiptIssuerName ?? '—' }}</p>
                        </div>
                        <div class="footer-block right">
                            @if ($receiptStampUrl)
                                <div class="stamp">
                                    <img src="{{ $receiptStampUrl }}" alt="">
                                </div>
                            @endif
                            <div class="sign-line">Authorized signature</div>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="receipt-footer">
                <div class="receipt-disclaimer">
                    <svg class="receipt-disclaimer__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <p class="receipt-disclaimer__text">
                        <strong>Disclaimer:</strong> Dues once paid are neither Refundable nor Adjustable in any case.
                    </p>
                </div>
                <div class="receipt-contact">
                    @include('lms.partials.print-contact-footer')
                </div>
            </footer>
        </div>
    </div>
    </div>
    </div>
