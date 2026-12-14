<?php

namespace App\Services;

use App\Models\FeeChallan;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentBatchTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\StoredPublicPath;

/**
 * Removes a student row and every finance / placement row that would otherwise
 * remain on the ledger after deactivate-only workflows.
 */
final class StudentPermanentDeleteService
{
    public function purge(Student $student, bool $deletePortalUser): void
    {
        DB::transaction(function () use ($student, $deletePortalUser): void {
            $studentId = (int) $student->id;

            $enrollmentIds = StudentBatchEnrollment::query()
                ->where('student_id', $studentId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $chargeIds = FeeCharge::query()
                ->where('student_id', $studentId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $paymentIds = FeePayment::query()
                ->where('student_id', $studentId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            FeeChallan::query()
                ->where(function ($q) use ($studentId, $enrollmentIds): void {
                    $q->where('student_id', $studentId);
                    if ($enrollmentIds !== []) {
                        $q->orWhereIn('enrollment_id', $enrollmentIds);
                    }
                })
                ->delete();

            FeeLedgerEntry::query()
                ->where(function ($q) use ($studentId, $enrollmentIds, $chargeIds, $paymentIds): void {
                    $q->where('student_id', $studentId);
                    if ($enrollmentIds !== []) {
                        $q->orWhereIn('enrollment_id', $enrollmentIds);
                    }
                    if ($chargeIds !== []) {
                        $q->orWhere(function ($w) use ($chargeIds): void {
                            $w->where('reference_type', 'fee_charge')
                                ->whereIn('reference_id', $chargeIds);
                        });
                    }
                    if ($paymentIds !== []) {
                        $q->orWhere(function ($w) use ($paymentIds): void {
                            $w->where('reference_type', 'fee_payment')
                                ->whereIn('reference_id', $paymentIds);
                        });
                    }
                })
                ->delete();

            if ($chargeIds !== [] || $paymentIds !== []) {
                FeePaymentAllocation::query()
                    ->where(function ($q) use ($chargeIds, $paymentIds): void {
                        if ($chargeIds !== [] && $paymentIds !== []) {
                            $q->whereIn('charge_id', $chargeIds)->orWhereIn('payment_id', $paymentIds);
                        } elseif ($chargeIds !== []) {
                            $q->whereIn('charge_id', $chargeIds);
                        } else {
                            $q->whereIn('payment_id', $paymentIds);
                        }
                    })
                    ->delete();
            }

            if ($paymentIds !== []) {
                FeePayment::query()->whereIn('id', $paymentIds)->delete();
            }

            if ($chargeIds !== []) {
                FeeCharge::query()->whereIn('id', $chargeIds)->delete();
            }

            StudentBatchTransfer::query()->where('student_id', $studentId)->delete();

            StudentBatchEnrollment::query()->where('student_id', $studentId)->delete();

            $picturePath = $student->picture_path;
            $userId = $student->user_id;

            $student->delete();

            if ($picturePath !== null && $picturePath !== '') {
                DB::afterCommit(function () use ($picturePath): void {
                    StoredPublicPath::delete($picturePath);
                });
            }

            if ($deletePortalUser && $userId !== null) {
                User::query()
                    ->where('id', $userId)
                    ->where('role', 'student')
                    ->delete();
            }
        });
    }
}
