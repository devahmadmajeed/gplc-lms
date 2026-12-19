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
        $uploadedLeft = filled($institute?->brand_receipt_logo_path)
            ? InstituteBranding::receiptLogoLeftAssetUrl()
            : null;
        $logoLeftUrl = $uploadedLeft ?: asset('images/receipt/gplc-crest.png');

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
        $descriptionSecondary = implode(' / ', array_values(array_filter([
            $methodLabel !== '—' ? $methodLabel : null,
            $reference,
        ])));

        $isVoided = $payment->voided_at !== null;
        $websiteLabel = filled($institute?->brand_contact_website)
            ? (preg_replace('#^https?://#i', '', rtrim(trim((string) $institute->brand_contact_website), '/')) ?? 'global.premiergroup.edu.pk')
            : 'global.premiergroup.edu.pk';

        return [
            'logoLeftUrl' => $logoLeftUrl,
            'watermarkUrl' => asset('images/receipt/gplc-crest.png'),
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
            'pendingInstallmentsLabel' => 'PKR '.MoneyAmount::formatMoneyDisplay(self::pendingInstallmentsAmount($payment)),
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

    private static function pendingInstallmentsAmount(FeePayment $payment): float
    {
        if ($payment->student_id === null) {
            return 0.0;
        }

        $charges = FeeCharge::query()
            ->where('student_id', $payment->student_id)
            ->semesterTuition()
            ->get(['id', 'amount']);

        if ($charges->isEmpty()) {
            return 0.0;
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

        $pending = 0.0;
        foreach ($charges as $charge) {
            $paid = (float) ($paidByCharge[$charge->id] ?? 0);
            $pending += max(0, round((float) $charge->amount - $paid, 2));
        }

        return $pending;
    }

    private static function receiptDate(mixed $paidOn): string
    {
        $carbon = LmsDate::toCarbon($paidOn);

        return $carbon !== null ? LmsDate::format($carbon, 'd/m/Y') : '—';
    }
}
