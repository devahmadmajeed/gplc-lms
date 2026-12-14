<?php

namespace App\Services;

use App\Models\FeeChallan;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\StudentBatchEnrollment;

class FeeCarryForwardService
{
    /**
     * Move all fee rows from one enrollment onto another (legacy / special cases).
     * Semester promotion uses {@see SemesterTransferTuitionService} instead and keeps the prior ledger on the old enrollment.
     *
     * @return int Number of fee_charges rows updated
     */
    public function moveOutstandingToEnrollment(StudentBatchEnrollment $fromEnrollment, StudentBatchEnrollment $toEnrollment): int
    {
        if ((int) $fromEnrollment->student_id !== (int) $toEnrollment->student_id) {
            return 0;
        }

        $fromId = (int) $fromEnrollment->id;
        $toId = (int) $toEnrollment->id;
        $studentId = (int) $fromEnrollment->student_id;
        $toBatchId = (int) $toEnrollment->batch_id;

        $chargeCount = FeeCharge::query()->where('enrollment_id', $fromId)->count();

        FeeCharge::query()->where('enrollment_id', $fromId)->update([
            'enrollment_id' => $toId,
            'batch_id' => $toBatchId,
        ]);

        FeePayment::query()->where('enrollment_id', $fromId)->update([
            'enrollment_id' => $toId,
        ]);

        FeeLedgerEntry::query()
            ->where('enrollment_id', $fromId)
            ->where('student_id', $studentId)
            ->update(['enrollment_id' => $toId]);

        FeeChallan::query()->where('enrollment_id', $fromId)->update([
            'enrollment_id' => $toId,
        ]);

        return $chargeCount;
    }
}
