<?php

namespace App\Support;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use Carbon\CarbonInterface;

/**
 * Print data for the Global Premier College fee receipt layout.
 */
final class FeeReceiptPrint
{
    /**
     * @return array{
     *     logoLeftUrl: string,
     *     logoRightUrl: string,
     *     collegeNameLead: string,
     *     collegeNameRest: string,
     *     collegeSubtitle: string,
     *     studentName: string,
     *     studentId: string,
     *     programme: string,
     *     receiptNo: string,
     *     paidOn: string,
     *     collegeLines: list<array{description: string, due: string, paid: string, outstanding: string, outstandingAmount: float}>,
     *     universityLines: list<array{description: string, due: string, paid: string, outstanding: string, outstandingAmount: float}>,
     *     collegeTotals: array{due: string, paid: string, outstanding: string},
     *     universityTotals: array{due: string, paid: string, outstanding: string},
     *     universityCurrency: string,
     *     universityHeading: string,
     *     outstandingNote: ?string,
     *     paymentMethod: string,
     *     reference: ?string,
     *     voidLabel: ?string,
     *     footerName: string,
     *     footerTagline: string,
     *     footerAddress: string,
     *     footerPhone: string,
     *     footerEmail: string
     * }
     */
    public static function forPayment(FeePayment $payment): array
    {
        $payment->loadMissing([
            'student',
            'enrollment.batch.academicLevel',
            'enrollment.batch.academicYear',
            'allocations.charge.fund',
            'allocations.charge.batch.academicLevel',
            'allocations.charge.enrollment.batch.academicLevel',
        ]);

        $paidByCharge = self::paidByChargeAsOf($payment);
        $collegeLines = [];
        $universityLines = [];
        $universityUsesGbp = false;
        $outstandingTotal = 0.0;
        $earliestDue = null;

        foreach ($payment->allocations as $allocation) {
            $line = self::lineForAllocation($allocation, $paidByCharge);
            $outstandingTotal += $line['outstandingAmount'];

            $charge = $allocation->charge;
            if ($charge !== null && $line['outstandingAmount'] > 0 && $charge->due_on !== null) {
                $dueOn = LmsDate::toCarbon($charge->due_on);
                if ($dueOn !== null && ($earliestDue === null || $dueOn->lt($earliestDue))) {
                    $earliestDue = $dueOn;
                }
            }

            if ($charge !== null && self::isUniversityCharge($charge)) {
                $universityLines[] = $line;
                $universityUsesGbp = $universityUsesGbp || self::chargeUsesGbp($charge);
            } else {
                $collegeLines[] = $line;
            }
        }

        $institute = InstituteBranding::institute();
        $universityCurrency = $universityUsesGbp ? 'GBP' : 'PKR';
        $uploadedLeft = filled($institute?->brand_receipt_logo_path)
            ? InstituteBranding::receiptLogoLeftAssetUrl()
            : null;
        $uploadedRight = filled($institute?->brand_receipt_logo_right_path)
            ? InstituteBranding::receiptLogoRightAssetUrl()
            : null;

        return [
            'logoLeftUrl' => $uploadedLeft ?: asset('images/receipt/gplc-crest.png'),
            'logoRightUrl' => $uploadedRight ?: asset('images/receipt/wolverhampton.png'),
            'collegeNameLead' => 'GLOBAL',
            'collegeNameRest' => 'PREMIER COLLEGE',
            'collegeSubtitle' => 'A project of Premier Group of Colleges',
            'studentName' => trim((string) ($payment->student?->full_name ?? '')) ?: '—',
            'studentId' => StudentRoll::displayOrNull(
                $payment->student?->currentEnrollment?->roll_no ?? $payment->enrollment?->roll_no
            ) ?? (filled($payment->student?->admission_no) ? (string) $payment->student->admission_no : '—'),
            'programme' => $payment->enrollment?->batch?->displayLabel() ?? '—',
            'receiptNo' => (string) $payment->receipt_no,
            'paidOn' => self::receiptDate($payment->paid_on),
            'collegeLines' => $collegeLines,
            'universityLines' => $universityLines,
            'collegeTotals' => self::totals($collegeLines),
            'universityTotals' => self::totals($universityLines),
            'universityCurrency' => $universityCurrency,
            'universityHeading' => 'University of Wolverhampton Fee',
            'outstandingNote' => self::outstandingNote($outstandingTotal, $earliestDue),
            'paymentMethod' => self::paymentMethodLabel($payment->method),
            'reference' => filled($payment->notes) ? trim((string) $payment->notes) : null,
            'voidLabel' => $payment->voided_at !== null
                ? 'VOID — '.$payment->voided_at->displayDate().(filled($payment->void_reason) ? ' — '.$payment->void_reason : '')
                : null,
            'footerName' => 'Global Premier College',
            'footerTagline' => 'International degrees, offered in Pakistan',
            'footerAddress' => 'Knowledge Avenue, G Magnolia Park, G.T. Road, Gujranwala, Pakistan',
            'footerPhone' => filled($institute?->brand_contact_phone)
                ? trim((string) $institute->brand_contact_phone)
                : '+92 300 9244199',
            'footerEmail' => filled($institute?->brand_contact_email)
                ? trim((string) $institute->brand_contact_email)
                : 'admissions@premiergroup.edu.pk',
        ];
    }

    /**
     * @param  array<int, float>  $paidByCharge
     * @return array{description: string, due: string, paid: string, outstanding: string, outstandingAmount: float}
     */
    private static function lineForAllocation(FeePaymentAllocation $allocation, array $paidByCharge): array
    {
        $charge = $allocation->charge;
        $due = $charge !== null ? (float) $charge->amount : (float) $allocation->amount;
        $paid = $charge !== null
            ? (float) ($paidByCharge[$charge->id] ?? $allocation->amount)
            : (float) $allocation->amount;
        $outstanding = max(0, round($due - $paid, 2));

        return [
            'description' => $charge !== null
                ? FeeChargeLabel::receiptLineLabel($charge)
                : 'Charge #'.$allocation->charge_id,
            'due' => MoneyAmount::formatMoneyDisplay($due),
            'paid' => MoneyAmount::formatMoneyDisplay($paid),
            'outstanding' => MoneyAmount::formatMoneyDisplay($outstanding),
            'outstandingAmount' => $outstanding,
        ];
    }

    /**
     * @return array<int, float>
     */
    private static function paidByChargeAsOf(FeePayment $payment): array
    {
        $chargeIds = $payment->allocations
            ->pluck('charge_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($chargeIds === []) {
            return [];
        }

        return FeePaymentAllocation::query()
            ->selectRaw('charge_id, SUM(amount) as paid_total')
            ->whereIn('charge_id', $chargeIds)
            ->whereHas('payment', function ($query) use ($payment): void {
                $query->where('id', '<=', $payment->id)
                    ->where(function ($inner) use ($payment): void {
                        $inner->whereNull('voided_at')->orWhere('id', $payment->id);
                    });
            })
            ->groupBy('charge_id')
            ->pluck('paid_total', 'charge_id')
            ->map(fn ($amount): float => (float) $amount)
            ->all();
    }

    /**
     * @param  list<array{due: string, paid: string, outstanding: string, outstandingAmount: float}>  $lines
     * @return array{due: string, paid: string, outstanding: string}
     */
    private static function totals(array $lines): array
    {
        $due = 0.0;
        $paid = 0.0;
        $outstanding = 0.0;

        foreach ($lines as $line) {
            $due += (float) str_replace(',', '', $line['due']);
            $paid += (float) str_replace(',', '', $line['paid']);
            $outstanding += $line['outstandingAmount'];
        }

        return [
            'due' => MoneyAmount::formatMoneyDisplay($due),
            'paid' => MoneyAmount::formatMoneyDisplay($paid),
            'outstanding' => MoneyAmount::formatMoneyDisplay($outstanding),
        ];
    }

    private static function isUniversityCharge(FeeCharge $charge): bool
    {
        $haystack = strtolower(trim(implode(' ', [
            (string) $charge->title,
            (string) ($charge->fund?->name ?? ''),
            (string) $charge->source,
        ])));

        foreach (['university', 'wolverhampton', 'uow', 'pu fee', 'pu fees'] as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private static function chargeUsesGbp(FeeCharge $charge): bool
    {
        $meta = is_array($charge->meta) ? $charge->meta : [];
        $currency = strtoupper(trim((string) ($meta['currency'] ?? '')));

        return $currency === 'GBP';
    }

    private static function outstandingNote(float $outstandingTotal, ?CarbonInterface $dueOn): ?string
    {
        if ($outstandingTotal <= 0) {
            return null;
        }

        $note = 'Outstanding balance of PKR '.MoneyAmount::formatMoneyDisplay($outstandingTotal);
        if ($dueOn !== null) {
            $note .= ' is due by '.LmsDate::format($dueOn, 'j F Y');
        }
        $note .= '.';

        return $note;
    }

    private static function receiptDate(mixed $paidOn): string
    {
        $carbon = LmsDate::toCarbon($paidOn);

        return $carbon !== null ? LmsDate::format($carbon, 'j F Y') : '—';
    }

    private static function paymentMethodLabel(?string $method): string
    {
        $method = trim((string) $method);

        return $method === '' ? '—' : ucwords($method);
    }
}
