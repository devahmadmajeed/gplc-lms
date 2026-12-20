<?php

namespace App\Support;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;

/**
 * Print data for the Global Premier College fee receipt layout.
 */
final class FeeReceiptPrint
{
    /**
     * @return array{
     *     logoLeftUrl: string,
     *     watermarkUrl: string,
     *     stampUrl: string,
     *     paidRibbonUrl: string,
     *     collegeName: string,
     *     collegeSubtitle: string,
     *     officeTitle: string,
     *     officeAddressLine1: string,
     *     officeAddressLine2: string,
     *     officePhone: string,
     *     officeEmail: string,
     *     studentName: string,
     *     studentId: string,
     *     descriptionPrimary: string,
     *     descriptionSecondary: string,
     *     receiptNo: string,
     *     paidOn: string,
     *     amountLabel: string,
     *     gbpAmountLabel: ?string,
     *     gbpRateLabel: ?string,
     *     pendingInstallmentsLabel: string,
     *     paidRibbon: string,
     *     isVoided: bool,
     *     voidLabel: ?string,
     *     disclaimer: string,
     *     websiteLabel: string,
     *     websiteUrl: string
     * }
     */
    public static function forPayment(FeePayment $payment): array
    {
        $payment->loadMissing([
            'student.currentEnrollment',
            'enrollment.batch.academicLevel',
            'enrollment.batch.academicYear',
            'allocations.charge.fund',
            'allocations.charge.batch.academicLevel',
            'allocations.charge.enrollment.batch.academicLevel',
        ]);

        $institute = InstituteBranding::institute();
        $logoLeftUrl = InstituteBranding::collegeReceiptPrintLogoAssetUrl();

        $programme = $payment->enrollment?->batch?->displayLabel() ?? '—';
        $feeLabels = [];
        foreach ($payment->allocations as $allocation) {
            if ($allocation->charge !== null) {
                $feeLabels[] = FeeChargeLabel::receiptLineLabel($allocation->charge);
            }
        }
        $feeLabels = array_values(array_unique(array_filter($feeLabels)));

        $descriptionPrimary = implode(' / ', array_values(array_filter([
            $programme !== '—' ? $programme : null,
            $feeLabels !== [] ? implode(', ', $feeLabels) : null,
        ])));

        $methodLabel = FeePaymentMethod::label($payment->method);
        $reference = filled($payment->notes) ? trim((string) $payment->notes) : null;
        $gbpRateLabel = null;
        $gbpAmountLabel = null;
        if ($payment->hasGbpConversion()) {
            $gbpAmountLabel = GbpFeeCharge::formatGbpExact($payment->gbpEquivalentAmount());
            $rateLabel = GbpFeeCharge::formatRate($payment->gbp_rate_pkr);
            $gbpRateLabel = $rateLabel !== '' ? '1 GBP = '.$rateLabel.' PKR' : null;
        }

        $descriptionSecondary = implode(' / ', array_values(array_filter([
            $methodLabel !== '—' ? $methodLabel : null,
            $gbpAmountLabel,
            $gbpRateLabel,
            $reference,
        ])));

        $isVoided = $payment->voided_at !== null;
        $websiteLabel = filled($institute?->brand_contact_website)
            ? (preg_replace('#^https?://#i', '', rtrim(trim((string) $institute->brand_contact_website), '/')) ?? 'global.premiergroup.edu.pk')
            : 'global.premiergroup.edu.pk';

        return [
            'logoLeftUrl' => $logoLeftUrl,
            'watermarkUrl' => $logoLeftUrl,
            'stampUrl' => InstituteBranding::receiptStampAssetUrl() ?: asset('images/receipt/accounts-office-stamp.png'),
            'paidRibbonUrl' => asset('images/receipt/paid-ribbon.png'),
            'collegeName' => 'GLOBAL PREMIER COLLEGE',
            'collegeSubtitle' => 'A project of Premier Group of Colleges',
            'officeTitle' => 'ACCOUNTS OFFICE',
            'officeAddressLine1' => 'Knowledge Avenue, G Magnolia Park,',
            'officeAddressLine2' => 'G.T. Road, Gujranwala, Pakistan',
            'officePhone' => filled($institute?->brand_contact_phone)
                ? trim((string) $institute->brand_contact_phone)
                : '+92 300 9244199',
            'officeEmail' => filled($institute?->brand_contact_email)
                ? trim((string) $institute->brand_contact_email)
                : 'admissions@premiergroup.edu.pk',
            'studentName' => trim((string) ($payment->student?->full_name ?? '')) ?: '—',
            'studentId' => StudentRoll::displayOrNull(
                $payment->student?->currentEnrollment?->roll_no ?? $payment->enrollment?->roll_no
            ) ?? (filled($payment->student?->admission_no) ? (string) $payment->student->admission_no : '—'),
            'descriptionPrimary' => $descriptionPrimary !== '' ? $descriptionPrimary : '—',
            'descriptionSecondary' => $descriptionSecondary !== '' ? $descriptionSecondary : '—',
            'receiptNo' => (string) $payment->receipt_no,
            'paidOn' => self::receiptDate($payment->paid_on),
            'amountLabel' => 'PKR '.MoneyAmount::formatMoneyDisplay($payment->amount),
            'gbpAmountLabel' => $gbpAmountLabel,
            'gbpRateLabel' => $gbpRateLabel,
            'pendingInstallmentsLabel' => self::pendingInstallmentsLabel($payment),
            'paidRibbon' => $isVoided ? 'VOID' : 'PAID',
            'isVoided' => $isVoided,
            'voidLabel' => $isVoided
                ? 'VOID — '.$payment->voided_at->displayDate().(filled($payment->void_reason) ? ' — '.$payment->void_reason : '')
                : null,
            'disclaimer' => 'Tuition, application, registration and other fees are not refundable or transferable. Please refer to the college refund policy for further information.',
            'websiteLabel' => $websiteLabel,
            'websiteUrl' => 'https://'.$websiteLabel,
        ];
    }

    /**
     * @return array{gbp: int, pkr: int}
     */
    private static function pendingInstallmentsTotals(FeePayment $payment): array
    {
        $gbp = 0;
        $pkr = 0;

        if ($payment->student_id === null) {
            return ['gbp' => 0, 'pkr' => 0];
        }

        $charges = FeeCharge::query()
            ->where('student_id', $payment->student_id)
            ->semesterTuition()
            ->get(['id', 'amount', 'currency', 'source', 'fee_fund_id', 'title']);

        if ($charges->isEmpty()) {
            return ['gbp' => 0, 'pkr' => 0];
        }

        $paidByCharge = FeePaymentAllocation::query()
            ->selectRaw('charge_id, SUM(amount) as paid_total')
            ->whereIn('charge_id', $charges->pluck('id')->all())
            ->whereHas('payment', function ($query) use ($payment): void {
                $query->where('id', '<=', $payment->id)
                    ->whereNull('voided_at');
            })
            ->groupBy('charge_id')
            ->pluck('paid_total', 'charge_id');

        foreach ($charges as $charge) {
            $paid = (float) ($paidByCharge[$charge->id] ?? 0);
            $outstanding = max(0, MoneyAmount::wholeRupees((float) $charge->amount - $paid));
            if (GbpFeeCharge::matches($charge)) {
                $gbp += $outstanding;
            } else {
                $pkr += $outstanding;
            }
        }

        return ['gbp' => $gbp, 'pkr' => $pkr];
    }

    private static function pendingInstallmentsLabel(FeePayment $payment): string
    {
        $totals = self::pendingInstallmentsTotals($payment);
        $rate = GbpFeeCharge::parseRate($payment->gbp_rate_pkr);
        $gbp = $totals['gbp'];

        if ($totals['pkr'] > 0 && $rate !== null) {
            $gbp += GbpFeeCharge::gbpFromPkr($totals['pkr'], $rate);
        }

        return GbpFeeCharge::formatGbpExact($gbp);
    }

    private static function receiptDate(mixed $paidOn): string
    {
        $carbon = LmsDate::toCarbon($paidOn);

        return $carbon !== null ? LmsDate::format($carbon, 'd/m/Y') : '—';
    }
}
