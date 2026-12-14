<?php

namespace App\Observers;

use App\Models\FeePayment;
use App\Support\StudentFeeCache;

class FeePaymentObserver
{
    public function saved(FeePayment $payment): void
    {
        $this->bumpStudent($payment);

        if ($payment->wasChanged('student_id')) {
            $previousStudentId = (int) $payment->getOriginal('student_id');
            if ($previousStudentId > 0 && $previousStudentId !== (int) $payment->student_id) {
                StudentFeeCache::bump($previousStudentId);
            }
        }
    }

    public function deleted(FeePayment $payment): void
    {
        $this->bumpStudent($payment);
    }

    private function bumpStudent(FeePayment $payment): void
    {
        StudentFeeCache::bump((int) $payment->student_id);
    }
}
