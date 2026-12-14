<?php

namespace App\Observers;

use App\Models\FeeCharge;
use App\Support\StudentFeeCache;

class FeeChargeObserver
{
    public function saved(FeeCharge $charge): void
    {
        $this->bumpStudent($charge);

        if ($charge->wasChanged('student_id')) {
            $previousStudentId = (int) $charge->getOriginal('student_id');
            if ($previousStudentId > 0 && $previousStudentId !== (int) $charge->student_id) {
                StudentFeeCache::bump($previousStudentId);
            }
        }
    }

    public function deleted(FeeCharge $charge): void
    {
        $this->bumpStudent($charge);
    }

    private function bumpStudent(FeeCharge $charge): void
    {
        StudentFeeCache::bump((int) $charge->student_id);
    }
}
