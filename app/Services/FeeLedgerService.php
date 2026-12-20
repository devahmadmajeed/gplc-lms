<?php

namespace App\Services;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\StudentBatchEnrollment;
use Carbon\CarbonInterface;

class FeeLedgerService
{
    public function postCharge(FeeCharge $charge): void
    {
        FeeLedgerEntry::query()->create([
            'institute_id' => $charge->institute_id,
            'student_id' => $charge->student_id,
            'enrollment_id' => $charge->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'charge',
            'description' => $charge->title,
            'debit' => $charge->amount,
            'credit' => 0,
            'reference_type' => 'fee_charge',
            'reference_id' => $charge->id,
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function postPayment(FeePayment $payment): void
    {
        $occurred = $payment->paid_on !== null
            ? $payment->paid_on->copy()->startOfDay()
            : now();

        FeeLedgerEntry::query()->create([
            'institute_id' => $payment->institute_id,
            'student_id' => $payment->student_id,
            'enrollment_id' => $payment->enrollment_id,
            'occurred_at' => $occurred,
            'entry_type' => 'payment',
            'description' => 'Receipt '.$payment->receipt_no,
            'debit' => 0,
            'credit' => $payment->amount,
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'created_by_user_id' => auth()->id(),
        ]);
    }

    /**
     * Reverse a prior receivable charge on the running ledger (e.g. superseded bulk semester lines).
     * Original {@see postCharge()} posted debit = amount; this posts credit = amount.
     */
    public function postChargeVoid(FeeCharge $charge, string $reason = ''): void
    {
        FeeLedgerEntry::query()->create([
            'institute_id' => $charge->institute_id,
            'student_id' => $charge->student_id,
            'enrollment_id' => $charge->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'charge_void',
            'description' => 'Removed charge: '.$charge->title,
            'debit' => 0,
            'credit' => $charge->amount,
            'reference_type' => 'fee_charge',
            'reference_id' => $charge->id,
            'meta' => $reason !== '' ? ['reason' => $reason] : [],
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function studentHasDuplicateUnpaidFundCharges(int $studentId): bool
    {
        return FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('source', 'fund')
            ->whereNotNull('fee_fund_id')
            ->where('paid_amount', 0)
            ->select(['enrollment_id', 'fee_fund_id'])
            ->groupBy('enrollment_id', 'fee_fund_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
    }

    public function collapseDuplicateUnpaidFundCharges(int $studentId): void
    {
        $charges = FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('source', 'fund')
            ->whereNotNull('fee_fund_id')
            ->where('paid_amount', 0)
            ->orderBy('id')
            ->get();

        foreach ($charges->groupBy(fn (FeeCharge $charge): string => ($charge->enrollment_id ?? 0).':'.(int) $charge->fee_fund_id) as $group) {
            if ($group->count() < 2) {
                continue;
            }

            foreach ($group->slice(1) as $duplicate) {
                if ($duplicate->allocations()->whereHas('payment', fn ($p) => $p->whereNull('voided_at'))->exists()) {
                    continue;
                }

                $this->postChargeVoid($duplicate, 'Duplicate fund charge removed.');
                $duplicate->delete();
            }
        }
    }

    public function syncChargeDueDate(FeeCharge $charge, ?CarbonInterface $dueOn): void
    {
        if ($dueOn === null) {
            return;
        }

        FeeLedgerEntry::query()
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->where('entry_type', 'charge')
            ->orderBy('id')
            ->limit(1)
            ->update(['occurred_at' => $dueOn->copy()->startOfDay()]);
    }

    public function syncChargeAmount(FeeCharge $charge, float $newAmount): void
    {
        $newAmount = round($newAmount, 2);
        $entry = FeeLedgerEntry::query()
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->where('entry_type', 'charge')
            ->orderBy('id')
            ->first();

        if ($entry !== null) {
            $entry->update(['debit' => $newAmount]);

            return;
        }

        $delta = round($newAmount - (float) $charge->amount, 2);
        if (abs($delta) > 0.009) {
            $this->postChargeAdjustment($charge, $delta, 'Fund charge amount updated.');
        }
    }

    public function postChargeAdjustment(FeeCharge $charge, float $delta, string $reason = ''): void
    {
        if (abs($delta) < 0.009) {
            return;
        }

        FeeLedgerEntry::query()->create([
            'institute_id' => $charge->institute_id,
            'student_id' => $charge->student_id,
            'enrollment_id' => $charge->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'charge_adjustment',
            'description' => 'Adjusted charge: '.$charge->title,
            'debit' => $delta > 0 ? round($delta, 2) : 0,
            'credit' => $delta < 0 ? round(abs($delta), 2) : 0,
            'reference_type' => 'fee_charge',
            'reference_id' => $charge->id,
            'meta' => $reason !== '' ? ['reason' => $reason] : [],
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function postPaymentAdjustment(FeePayment $payment, float $delta, string $reason = ''): void
    {
        if (abs($delta) < 0.009) {
            return;
        }

        $occurred = $payment->paid_on !== null
            ? $payment->paid_on->copy()->startOfDay()
            : now();

        FeeLedgerEntry::query()->create([
            'institute_id' => $payment->institute_id,
            'student_id' => $payment->student_id,
            'enrollment_id' => $payment->enrollment_id,
            'occurred_at' => $occurred,
            'entry_type' => 'payment_adjustment',
            'description' => 'Receipt '.$payment->receipt_no.' adjusted',
            'debit' => $delta < 0 ? round(abs($delta), 2) : 0,
            'credit' => $delta > 0 ? round($delta, 2) : 0,
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'meta' => $reason !== '' ? ['reason' => $reason] : [],
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function postGbpConversion(FeePayment $payment): void
    {
        $delta = $this->gbpConversionDelta($payment);
        if (abs($delta) < 0.009) {
            return;
        }

        $occurred = $payment->paid_on !== null
            ? $payment->paid_on->copy()->startOfDay()
            : now();

        FeeLedgerEntry::query()->create([
            'institute_id' => $payment->institute_id,
            'student_id' => $payment->student_id,
            'enrollment_id' => $payment->enrollment_id,
            'occurred_at' => $occurred,
            'entry_type' => 'gbp_conversion',
            'description' => 'GBP conversion receipt '.$payment->receipt_no,
            'debit' => $delta > 0 ? round($delta, 2) : 0,
            'credit' => $delta < 0 ? round(abs($delta), 2) : 0,
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function postGbpConversionVoid(FeePayment $payment): void
    {
        $delta = $this->gbpConversionDelta($payment);
        if (abs($delta) < 0.009) {
            return;
        }

        FeeLedgerEntry::query()->create([
            'institute_id' => $payment->institute_id,
            'student_id' => $payment->student_id,
            'enrollment_id' => $payment->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'gbp_conversion_void',
            'description' => 'Void GBP conversion receipt '.$payment->receipt_no,
            'debit' => $delta < 0 ? round(abs($delta), 2) : 0,
            'credit' => $delta > 0 ? round($delta, 2) : 0,
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'meta' => ['reason' => $payment->void_reason],
            'created_by_user_id' => auth()->id(),
        ]);
    }

    public function postPaymentVoid(FeePayment $payment): void
    {
        FeeLedgerEntry::query()->create([
            'institute_id' => $payment->institute_id,
            'student_id' => $payment->student_id,
            'enrollment_id' => $payment->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'payment_void',
            'description' => 'Void receipt '.$payment->receipt_no,
            'debit' => $payment->amount,
            'credit' => 0,
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'meta' => ['reason' => $payment->void_reason],
            'created_by_user_id' => auth()->id(),
        ]);
    }

    private function gbpConversionDelta(FeePayment $payment): float
    {
        $gbpAmount = (float) ($payment->gbp_amount ?? 0);
        $gbpPkrAmount = (float) ($payment->gbp_pkr_amount ?? 0);
        if ($gbpAmount < 0.009 || $gbpPkrAmount < 0.009) {
            return 0.0;
        }

        return round($gbpPkrAmount - $gbpAmount, 2);
    }

    public function postCarryForward(FeeCharge $charge, StudentBatchEnrollment $fromEnrollment): void
    {
        FeeLedgerEntry::query()->create([
            'institute_id' => $charge->institute_id,
            'student_id' => $charge->student_id,
            'enrollment_id' => $charge->enrollment_id,
            'occurred_at' => now(),
            'entry_type' => 'carry_forward',
            'description' => 'Carry-forward due moved from enrollment #'.$fromEnrollment->id,
            'debit' => 0,
            'credit' => 0,
            'reference_type' => 'fee_charge',
            'reference_id' => $charge->id,
            'meta' => ['from_enrollment_id' => $fromEnrollment->id],
            'created_by_user_id' => auth()->id(),
        ]);
    }
}
