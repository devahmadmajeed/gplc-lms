<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentBatchTransfer;
use App\Services\SemesterTransferTuitionService;
use App\Services\StudentAdvanceEnrollmentService;
use App\Support\StudentRoll;
use App\Support\StudentSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Move every active student in one batch into another batch (e.g. next term / section).
 */
class StudentBulkSemesterTransferController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private SemesterTransferTuitionService $semesterTransferTuition,
        private StudentAdvanceEnrollmentService $advanceEnrollment,
    ) {}

    public function create(): View
    {
        $batches = Batch::forDropdown($this->defaultInstitute()->id);

        return view('lms.students.bulk-semester-transfer', compact('batches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_batch_id' => ['required', 'integer', 'exists:batches,id'],
            'to_batch_id' => ['required', 'integer', 'exists:batches,id', 'different:from_batch_id'],
            'effective_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
            'preserve_roll_numbers' => ['nullable', 'boolean'],
        ]);

        $preserve = $request->boolean('preserve_roll_numbers', true);

        $fromBatch = Batch::query()->findOrFail($data['from_batch_id']);
        $toBatch = Batch::query()->findOrFail($data['to_batch_id']);

        if ($fromBatch->institute_id !== $toBatch->institute_id) {
            return back()
                ->withErrors(['to_batch_id' => 'Source and target batches must belong to the same institute.'])
                ->withInput();
        }

        $enrollments = StudentSearch::joinActiveStudentsOnEnrollment(
            StudentBatchEnrollment::query()
                ->select('student_batch_enrollments.*')
                ->where('student_batch_enrollments.batch_id', $fromBatch->id)
                ->where('student_batch_enrollments.status', 'active')
                ->whereNull('student_batch_enrollments.left_on'),
            (int) $fromBatch->institute_id
        )
            ->with(['student'])
            ->orderByRollNo()
            ->get();

        if ($enrollments->isEmpty()) {
            return back()
                ->withErrors(['from_batch_id' => 'No active students found in the source batch to move.'])
                ->withInput();
        }

        $rollsInTarget = StudentBatchEnrollment::query()
            ->where('batch_id', $toBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->pluck('roll_no')
            ->all();

        $rollsInTargetSet = array_flip($rollsInTarget);

        $movingStudentIds = $enrollments->pluck('student_id')->unique()->values()->all();

        $rollsUsedOutsideMoving = StudentBatchEnrollment::query()
            ->where('status', 'active')
            ->whereNull('left_on')
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $fromBatch->institute_id))
            ->whereNotIn('student_id', $movingStudentIds)
            ->pluck('roll_no')
            ->map(fn ($r) => (string) $r)
            ->all();

        $instituteRollKeys = array_unique(array_merge(array_keys($rollsInTargetSet), $rollsUsedOutsideMoving));
        $instituteRollSet = array_flip($instituteRollKeys);

        $newRollByEnrollmentId = [];

        if ($preserve) {
            foreach ($enrollments as $enrollment) {
                $roll = (string) $enrollment->roll_no;
                if (isset($rollsInTargetSet[$roll])) {
                    return back()
                        ->withErrors([
                            'to_batch_id' => 'Roll '.StudentRoll::display($roll).' is already used in the target batch. Clear the conflict, turn off “keep roll numbers”, or pick another target batch.',
                        ])
                        ->withInput();
                }
                if (StudentRoll::isActiveRollHeldByAnotherStudent($roll, (int) $fromBatch->institute_id, (int) $enrollment->student_id)) {
                    return back()
                        ->withErrors([
                            'to_batch_id' => 'Roll '.StudentRoll::display($roll).' is already used by another active student in your institute. Clear the conflict, turn off “keep roll numbers”, or pick another target batch.',
                        ])
                        ->withInput();
                }
                $newRollByEnrollmentId[$enrollment->id] = $roll;
            }
        } else {
            $autoRolls = $this->reserveAutoRollNumbers($enrollments->count(), $instituteRollSet);
            $i = 0;
            foreach ($enrollments as $enrollment) {
                $newRollByEnrollmentId[$enrollment->id] = $autoRolls[$i];
                $i++;
            }
        }

        $moved = 0;
        $tuitionLinesPosted = 0;

        DB::transaction(function () use ($data, $enrollments, $newRollByEnrollmentId, $toBatch, &$moved, &$tuitionLinesPosted): void {
            foreach ($enrollments as $fromEnrollment) {
                $newRoll = StudentRoll::normalize((string) $newRollByEnrollmentId[$fromEnrollment->id]);
                if ($newRoll === '') {
                    throw new \RuntimeException('Invalid roll for student #'.$fromEnrollment->student_id.'.');
                }

                $fromEnrollment->update([
                    'status' => 'transferred',
                    'left_on' => $data['effective_on'],
                ]);

                $student = $fromEnrollment->student;
                $toEnrollment = $this->advanceEnrollment->promoteToActiveEnrollmentForTransfer(
                    $student,
                    $toBatch,
                    $newRoll,
                    $data['effective_on'],
                );

                StudentBatchTransfer::query()->create([
                    'student_id' => $fromEnrollment->student_id,
                    'from_enrollment_id' => $fromEnrollment->id,
                    'to_enrollment_id' => $toEnrollment->id,
                    'reason' => $data['reason'] ?? null,
                    'performed_by_user_id' => auth()->id(),
                ]);

                $tuitionLinesPosted += $this->semesterTransferTuition->seedTuitionForNewEnrollment(
                    $student,
                    $fromEnrollment,
                    $toEnrollment,
                    $toBatch,
                    $data['effective_on'],
                );

                $moved++;
            }
        });

        $status = "Moved {$moved} student(s) from {$fromBatch->name} into {$toBatch->name}.";
        if ($tuitionLinesPosted > 0) {
            $status .= " Posted {$tuitionLinesPosted} tuition installment line(s) for the new semester (prior semester ledger unchanged).";
        }

        return redirect()
            ->route('students.index', ['status' => 'active'])
            ->with('status', $status);
    }

    /**
     * @param  array<string, int>  $existingRollSet  flip map of roll_no => 1 for active rows in target batch
     * @return list<string>
     */
    private function reserveAutoRollNumbers(int $count, array $existingRollSet): array
    {
        $used = $existingRollSet;
        $next = 1;
        $assigned = [];

        for ($k = 0; $k < $count; $k++) {
            while (isset($used[(string) $next])) {
                $next++;
            }
            $roll = (string) $next;
            $assigned[] = $roll;
            $used[$roll] = 1;
            $next++;
        }

        return $assigned;
    }
}
