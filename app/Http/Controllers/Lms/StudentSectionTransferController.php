<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\StudentBatchEnrollment;
use App\Support\StudentRoll;
use App\Support\StudentSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Move students between class sections within the same annual year and same programme semester.
 * Updates the existing enrollment row (fee ledger / charges stay on the same enrollment_id).
 */
class StudentSectionTransferController extends Controller
{
    use ResolvesDefaultInstitute;

    public function create(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $years = AcademicYear::query()
            ->where('institute_id', $instituteId)
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        $levels = AcademicLevel::query()
            ->where('institute_id', $instituteId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $batches = Batch::forDropdown($instituteId);

        $batchPayload = $batches->map(static fn (Batch $b): array => [
            'id' => $b->id,
            'academic_year_id' => $b->academic_year_id,
            'academic_level_id' => $b->academic_level_id,
            'semester_term' => $b->semester_term,
            'section_name' => $b->name,
            'label' => $b->displayLabel(),
        ])->values()->all();

        return view('lms.students.section-transfer', [
            'years' => $years,
            'levels' => $levels,
            'batchesJson' => $batchPayload,
        ]);
    }

    public function enrollmentsInBatch(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $batchId = $request->integer('batch_id');
        if (! $batchId) {
            return response()->json([]);
        }

        $batch = Batch::query()->where('institute_id', $instituteId)->whereKey($batchId)->first();
        if ($batch === null) {
            return response()->json([], 404);
        }

        $rows = StudentBatchEnrollment::query()
            ->select('student_batch_enrollments.*')
            ->where('student_batch_enrollments.batch_id', $batch->id)
            ->where('student_batch_enrollments.status', 'active')
            ->whereNull('student_batch_enrollments.left_on');
        StudentSearch::joinActiveStudentsOnEnrollment($rows, $instituteId)
            ->with(['student:id,full_name'])
            ->orderByRollNo()
            ->get()
            ->map(fn (StudentBatchEnrollment $e): array => [
                'enrollment_id' => $e->id,
                'student_id' => $e->student_id,
                'full_name' => $e->student?->full_name ?? '',
                'roll_no' => $e->roll_no,
                'roll_display' => StudentRoll::display($e->roll_no),
            ])
            ->values();

        return response()->json($rows);
    }

    public function store(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;

        $data = $request->validate([
            'from_batch_id' => ['required', 'integer', 'exists:batches,id'],
            'to_batch_id' => ['required', 'integer', 'exists:batches,id', 'different:from_batch_id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $from = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['from_batch_id']);
        $to = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['to_batch_id']);

        if (! $from->isSameSemesterPlacementAs($to)) {
            return back()
                ->withErrors([
                    'to_batch_id' => 'Target section must be the same annual year, same programme semester (level), and same spring/fall term as the source section.',
                ])
                ->withInput();
        }

        $studentIds = array_values(array_unique(array_map('intval', $data['student_ids'])));

        try {
            DB::transaction(function () use ($from, $to, $studentIds): void {
                foreach ($studentIds as $studentId) {
                    $enrollment = StudentBatchEnrollment::query()
                        ->where('student_id', $studentId)
                        ->where('batch_id', $from->id)
                        ->where('status', 'active')
                        ->whereNull('left_on')
                        ->first();

                    if ($enrollment === null) {
                        throw new \RuntimeException('Student #'.$studentId.' is not in an active enrollment for the source section.');
                    }

                    $roll = (string) $enrollment->roll_no;
                    $taken = StudentBatchEnrollment::query()
                        ->where('batch_id', $to->id)
                        ->where('roll_no', $roll)
                        ->where('id', '!=', $enrollment->id)
                        ->where('status', 'active')
                        ->whereNull('left_on')
                        ->exists();

                    if ($taken) {
                        throw new \RuntimeException('Roll '.$roll.' is already used in the target section for another student. Change the roll on one of the students first.');
                    }

                    FeeCharge::query()
                        ->where('enrollment_id', $enrollment->id)
                        ->update(['batch_id' => $to->id]);

                    $enrollment->update(['batch_id' => $to->id]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['student_ids' => $e->getMessage()])->withInput();
        }

        $n = count($studentIds);

        return redirect()
            ->route('students.section-transfer')
            ->with('status', "{$n} student(s) moved to {$to->name}. Fee records stayed on the same semester enrollment.");
    }
}
