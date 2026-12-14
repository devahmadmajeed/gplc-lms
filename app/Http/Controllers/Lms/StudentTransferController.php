<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentBatchTransfer;
use App\Services\SemesterTransferTuitionService;
use App\Services\StudentAdvanceEnrollmentService;
use App\Support\StudentRoll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Batch transfer: one form POST, one DB transaction, easy to read top-to-bottom.
 */
class StudentTransferController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private SemesterTransferTuitionService $semesterTransferTuition,
        private StudentAdvanceEnrollmentService $advanceEnrollment,
    ) {}

    public function create(): View
    {
        $students = Student::query()->where('is_active', true)->orderByRollNo()->get();

        $batches = Batch::forDropdown($this->defaultInstitute()->id);

        // Query string from the list/profile, or session old input after a failed submit.
        $prefillStudentId = request()->query('student') ?? old('student_id');

        $fromEnrollments = collect();
        if ($prefillStudentId !== null && $prefillStudentId !== '') {
            $picked = Student::query()->find($prefillStudentId);
            if ($picked) {
                $fromEnrollments = $picked->enrollments()
                    ->where('status', 'active')
                    ->whereNull('left_on')
                    ->with('batch.academicLevel')
                    ->get();
            }
        }

        return view('lms.students.transfers', [
            'students' => $students,
            'batches' => $batches,
            'prefillStudentId' => $prefillStudentId,
            'fromEnrollments' => $fromEnrollments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'from_batch_id' => 'required|integer|exists:batches,id',
            'to_batch_id' => 'required|integer|exists:batches,id|different:from_batch_id',
            'new_roll_no' => 'required|string|max:32',
            'effective_on' => 'required|date',
            'reason' => 'nullable|string|max:500',
        ]);

        $data['new_roll_no'] = StudentRoll::normalize($data['new_roll_no']);
        if ($data['new_roll_no'] === '') {
            return back()
                ->withErrors(['new_roll_no' => 'Enter a valid roll number.'])
                ->withInput();
        }

        $student = Student::query()->findOrFail($data['student_id']);

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $data['from_batch_id'])
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();

        if ($fromEnrollment === null) {
            return back()
                ->withErrors(['from_batch_id' => 'This student is not in an active enrollment for the batch you picked.'])
                ->withInput();
        }

        if (StudentRoll::isActiveRollHeldByAnotherStudent(
            $data['new_roll_no'],
            (int) $student->institute_id,
            (int) $student->id,
        )) {
            return back()
                ->withErrors(['new_roll_no' => 'This roll number is already assigned to another active student in your institute.'])
                ->withInput();
        }

        $toBatch = Batch::query()->findOrFail($data['to_batch_id']);

        $tuitionLinesPosted = 0;

        DB::transaction(function () use ($data, $student, $fromEnrollment, $toBatch, &$tuitionLinesPosted): void {
            $fromEnrollment->update([
                'status' => 'transferred',
                'left_on' => $data['effective_on'],
            ]);

            $toEnrollment = $this->advanceEnrollment->promoteToActiveEnrollmentForTransfer(
                $student,
                $toBatch,
                $data['new_roll_no'],
                $data['effective_on'],
            );

            StudentBatchTransfer::query()->create([
                'student_id' => $student->id,
                'from_enrollment_id' => $fromEnrollment->id,
                'to_enrollment_id' => $toEnrollment->id,
                'reason' => $data['reason'] ?? null,
                'performed_by_user_id' => auth()->id(),
            ]);

            $tuitionLinesPosted = $this->semesterTransferTuition->seedTuitionForNewEnrollment(
                $student,
                $fromEnrollment,
                $toEnrollment,
                $toBatch,
                $data['effective_on'],
            );
        });

        $status = 'Student moved to the new batch successfully.';
        if ($tuitionLinesPosted > 0) {
            $status .= ' '.$tuitionLinesPosted.' tuition installment line(s) posted for the new semester; the previous semester ledger is unchanged.';
        }

        return redirect()
            ->route('students.show', $student)
            ->with('status', $status);
    }
}
