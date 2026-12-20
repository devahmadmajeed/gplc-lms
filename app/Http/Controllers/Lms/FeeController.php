<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\FeeChallan;
use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\FeeLedgerEntry;
use App\Models\FeePackage;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\AdmissionFeeChargeService;
use App\Services\AdvanceSemesterBillingService;
use App\Services\ChallanPrintService;
use App\Services\FeeLedgerService;
use App\Services\PriorSemesterFeeArrearsService;
use App\Services\ReviseSemesterDiscountService;
use App\Services\StudentAdvanceEnrollmentService;
use App\Services\StudentFeePickerService;
use App\Support\FeeChargeLabel;
use App\Support\FeeReceiptPrint;
use App\Support\GbpFeeCharge;
use App\Support\LmsDate;
use App\Support\MoneyAmount;
use App\Support\PostedSemesterTuitionSummary;
use App\Support\StudentAdmissionFeeSnapshot;
use App\Support\StudentRoll;
use App\Support\StudentRosterFilter;
use App\Support\StudentSearch;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class FeeController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private FeeLedgerService $ledger,
        private ChallanPrintService $challanPrint,
        private AdmissionFeeChargeService $admissionFeeCharges,
        private StudentAdvanceEnrollmentService $advanceEnrollments,
        private AdvanceSemesterBillingService $advanceSemesterBilling,
        private PriorSemesterFeeArrearsService $priorSemesterArrears,
        private StudentFeePickerService $studentFeePicker,
        private ReviseSemesterDiscountService $reviseSemesterDiscount,
    ) {}

    public function generate(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $this->commonFormData();
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
        $feeBatchesJson = $this->feeGenerateBatchesPayload($batches);
        $data['academicYears'] = AcademicYear::query()
            ->where('institute_id', $instituteId)
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();
        $data['feeGenerateInitial'] = $this->feeGenerateAlpineInitial($feeBatchesJson, [
            'student_id' => $request->integer('student_id'),
            'batch_id' => $request->integer('batch_id'),
        ]);
        unset($data['packages']);

        return view('lms.fees.generate', $data);
    }

    public function generateStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'tuition_total' => ['required', 'string', 'max:40'],
            'discount_amount' => ['nullable', 'string', 'max:40'],
            'due_on' => ['nullable', 'date'],
            'as_semester_installments' => ['nullable', 'boolean'],
            'installment_1' => ['nullable', 'string', 'max:40'],
            'installment_2' => ['nullable', 'string', 'max:40'],
            'installment_3' => ['nullable', 'string', 'max:40'],
        ]);

        $student = Student::query()->where('institute_id', $instituteId)->findOrFail($data['student_id']);
        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['batch_id']);
        $enrollment = $this->advanceEnrollments->enrollmentForFeePosting((int) $student->id, (int) $batch->id)
            ?? $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $batch);

        $asInstallments = $request->boolean('as_semester_installments');
        if ($this->enrollmentHasIndividualSemesterTuition($instituteId, $enrollment) && ! $asInstallments) {
            return back()->withErrors([
                'student_id' => 'This student already has semester tuition posted. Select them from search to edit existing installment fees.',
            ])->withInput();
        }

        $baseTitle = 'Semester tuition';

        $grossCents = MoneyAmount::parseToCents($data['tuition_total'] ?? '');
        if ($grossCents === null || $grossCents <= 0) {
            return back()->withErrors(['tuition_total' => 'Enter a valid total fee amount.'])->withInput();
        }

        $discountCents = MoneyAmount::parseToCents($data['discount_amount'] ?? '') ?? 0;
        if ($discountCents < 0) {
            return back()->withErrors(['discount_amount' => 'Discount cannot be negative.'])->withInput();
        }
        if ($discountCents > $grossCents) {
            return back()->withErrors(['discount_amount' => 'Discount cannot exceed the total fee.'])->withInput();
        }

        $finalCents = $grossCents - $discountCents;
        if ($finalCents < 0) {
            return back()->withErrors(['discount_amount' => 'Invalid discount for this total fee.'])->withInput();
        }

        $source = $asInstallments ? 'semester_fee' : 'manual_batch_generate';
        $feePackageId = null;

        $installmentCents = [
            MoneyAmount::parseToCents(trim((string) ($data['installment_1'] ?? ''))),
            MoneyAmount::parseToCents(trim((string) ($data['installment_2'] ?? ''))),
            MoneyAmount::parseToCents(trim((string) ($data['installment_3'] ?? ''))),
        ];

        $partsForCharges = null;
        if ($finalCents === 0) {
            if ($asInstallments) {
                foreach ($installmentCents as $ic) {
                    if ($ic !== null && $ic > 0) {
                        return back()->withErrors([
                            'installment_1' => 'With a 100% discount (final fee 0), clear all three installment fields or set them to zero.',
                        ])->withInput();
                    }
                }
            }
            $partsForCharges = [];
        } elseif ($asInstallments) {
            $allBlank = $installmentCents[0] === null && $installmentCents[1] === null && $installmentCents[2] === null;
            $tripleZeroClear = $finalCents > 0
                && $installmentCents[0] === 0 && $installmentCents[1] === 0 && $installmentCents[2] === 0;
            if ($allBlank) {
                $partsForCharges = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents($finalCents);
            } elseif ($tripleZeroClear) {
                // Explicit 0 / 0 / 0: remove replaceable semester installments and post no new tuition lines
                // (package gross/discount fields are unchanged; receivable for this semester posting becomes zero).
                $partsForCharges = [];
            } else {
                $anyMissing = false;
                foreach ($installmentCents as $ic) {
                    if ($ic === null || $ic <= 0) {
                        $anyMissing = true;
                        break;
                    }
                }
                if ($anyMissing) {
                    return back()->withErrors([
                        'installment_1' => 'Enter all three installment amounts, or clear all three to use the automatic equal split. Enter 0, 0, and 0 on all three to clear semester tuition charges while keeping your total/discount figures.',
                    ])->withInput();
                }
                $sumInst = MoneyAmount::installmentSumCents($installmentCents);
                if ($sumInst !== $finalCents) {
                    return back()->withErrors([
                        'installment_1' => 'The three installments must add up exactly to the final fee after discount ('.MoneyAmount::centsToDecimal($finalCents).'). Current sum: '.MoneyAmount::centsToDecimal($sumInst).'.',
                    ])->withInput();
                }
                $labels = ['Semester installment 1', 'Semester installment 2', 'Semester installment 3'];
                $partsForCharges = [];
                foreach ($installmentCents as $idx => $ic) {
                    $partsForCharges[] = [
                        'label' => $labels[$idx],
                        'due' => 'Calendar TBD',
                        'amount' => MoneyAmount::centsToDecimal((int) $ic),
                    ];
                }
            }
            if (($partsForCharges === null || $partsForCharges === []) && ! $tripleZeroClear) {
                return back()->withErrors(['tuition_total' => 'Could not build installment lines for this amount.'])->withInput();
            }
        }

        $removedPrior = 0;
        DB::transaction(function () use ($enrollment, $batch, $data, $instituteId, $source, $baseTitle, $asInstallments, $feePackageId, $finalCents, $partsForCharges, $grossCents, $discountCents, &$removedPrior): void {
            $dueOn = $data['due_on'] ?? null;
            $removedPrior = $this->removeReplaceableSemesterInstallments($instituteId, $enrollment, $batch);

            if ($asInstallments && $finalCents === 0) {
                $partsForCharges = StudentAdmissionFeeSnapshot::fullWaiverInstallmentParts();
            }

            if ($asInstallments && is_array($partsForCharges) && $partsForCharges !== []) {
                foreach ($partsForCharges as $idx => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $instLabel = trim((string) ($row['label'] ?? '')) ?: 'Installment '.($idx + 1);
                    $amountStr = trim((string) ($row['amount'] ?? ''));
                    $partCents = MoneyAmount::parseToCents($amountStr);
                    if ($partCents === null || $partCents < 0) {
                        continue;
                    }
                    if ($partCents === 0 && $finalCents > 0) {
                        continue;
                    }
                    $title = $baseTitle.' – '.$instLabel;
                    $charge = FeeCharge::query()->create([
                        'institute_id' => $instituteId,
                        'student_id' => $enrollment->student_id,
                        'enrollment_id' => $enrollment->id,
                        'batch_id' => $batch->id,
                        'fee_package_id' => $feePackageId,
                        'source' => 'semester_installment',
                        'title' => $title,
                        'due_on' => $dueOn,
                        'amount' => MoneyAmount::centsToDecimal($partCents),
                        'paid_amount' => 0,
                        'status' => 'open',
                        'meta' => [
                            'semester_fee_base_title' => $baseTitle,
                            'semester_fee_gross_cents' => $grossCents,
                            'semester_fee_discount_cents' => $discountCents,
                            'semester_fee_final_cents' => $finalCents,
                            'installment_index' => $idx,
                            'installment_label' => $instLabel,
                            'installment' => $instLabel,
                        ],
                    ]);
                    $this->ledger->postCharge($charge);
                }

                return;
            }

            if ($asInstallments && is_array($partsForCharges) && $partsForCharges === []) {
                return;
            }

            if ($finalCents === 0) {
                $charge = FeeCharge::query()->create([
                    'institute_id' => $instituteId,
                    'student_id' => $enrollment->student_id,
                    'enrollment_id' => $enrollment->id,
                    'batch_id' => $batch->id,
                    'fee_package_id' => $feePackageId,
                    'source' => $source,
                    'title' => $baseTitle,
                    'due_on' => $dueOn,
                    'amount' => '0',
                    'paid_amount' => 0,
                    'status' => 'open',
                    'meta' => [
                        'semester_fee_gross_cents' => $grossCents,
                        'semester_fee_discount_cents' => $discountCents,
                        'semester_fee_final_cents' => $finalCents,
                    ],
                ]);
                $this->ledger->postCharge($charge);

                return;
            }

            $charge = FeeCharge::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'batch_id' => $batch->id,
                'fee_package_id' => $feePackageId,
                'source' => $source,
                'title' => $baseTitle,
                'due_on' => $dueOn,
                'amount' => MoneyAmount::centsToDecimal($finalCents),
                'paid_amount' => 0,
                'status' => 'open',
                'meta' => [
                    'semester_fee_gross_cents' => $grossCents,
                    'semester_fee_discount_cents' => $discountCents,
                    'semester_fee_final_cents' => $finalCents,
                ],
            ]);
            $this->ledger->postCharge($charge);
        });

        $studentLabel = $student->full_name;

        $tripleZeroClear = $asInstallments && $finalCents > 0
            && $installmentCents[0] === 0 && $installmentCents[1] === 0 && $installmentCents[2] === 0;

        if ($finalCents === 0) {
            $prefix = $removedPrior > 0 ? 'Removed '.$removedPrior.' prior unpaid semester installment line(s). ' : '';

            return back()->with(
                'status',
                $prefix.'Full fee waiver (100% discount): semester tuition posted on the ledger with zero balance for '.$studentLabel.'.'
            );
        }

        if ($tripleZeroClear) {
            $prefix = $removedPrior > 0 ? 'Removed '.$removedPrior.' prior unpaid semester installment line(s). ' : '';

            return back()->with(
                'status',
                $prefix.'Semester tuition installments cleared (all three lines set to 0). No new tuition charges were posted; balance sheet totals reflect only remaining charges.'
            );
        }

        $prefix = $removedPrior > 0 ? 'Removed '.$removedPrior.' prior unpaid semester installment line(s). ' : '';

        return back()->with(
            'status',
            $prefix.($asInstallments
                ? 'Semester tuition posted as three installments for '.$studentLabel.'.'
                : 'Semester tuition charge posted for '.$studentLabel.'.')
        );
    }

    public function generateStudentPrefill(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $batchId = $request->integer('batch_id');
        $studentId = $request->integer('student_id');
        if ($batchId <= 0 || $studentId <= 0) {
            return response()->json(['found' => false]);
        }

        $enrollment = $this->advanceEnrollments->enrollmentForFeePosting($studentId, $batchId);
        if ($enrollment === null) {
            return response()->json(['found' => false]);
        }

        $charges = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->where('student_id', $studentId)
            ->where('enrollment_id', $enrollment->id)
            ->where('source', 'semester_installment')
            ->whereNull('fee_fund_id')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderByDesc('id')
            ->get();

        if ($charges->isEmpty()) {
            return response()->json(['found' => false]);
        }

        /** @var Collection<string, Collection<int, FeeCharge>> $cohorts */
        $cohorts = $charges->groupBy(static function (FeeCharge $charge): string {
            $meta = is_array($charge->meta) ? $charge->meta : [];
            $gross = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : -1;
            $discount = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : -1;
            $final = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : -1;

            return $gross.'|'.$discount.'|'.$final;
        });
        $latestKey = $cohorts->keys()->sortByDesc(fn (string $k) => $cohorts->get($k)?->max('id') ?? 0)->first();
        $latest = $latestKey !== null ? $cohorts->get((string) $latestKey) : null;
        if (! $latest || $latest->isEmpty()) {
            return response()->json(['found' => false]);
        }

        $first = $latest->first();
        $meta = is_array($first->meta) ? $first->meta : [];
        $grossCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
        $discountCents = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : 0;
        $finalCents = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null;
        if ($finalCents === null) {
            $finalCents = (int) $latest->sum(fn (FeeCharge $c): int => MoneyAmount::parseToCents((string) $c->amount) ?? 0);
        }
        if ($grossCents === null) {
            $grossCents = max(0, $finalCents + $discountCents);
        }

        $sortedInstallments = $latest
            ->sortBy(static function (FeeCharge $c): string {
                $meta = is_array($c->meta) ? $c->meta : [];
                $idx = isset($meta['installment_index']) ? (int) $meta['installment_index'] : 999;

                return str_pad((string) $idx, 4, '0', STR_PAD_LEFT).'-'.str_pad((string) $c->id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        $inst = ['', '', ''];
        for ($i = 0; $i < 3; $i++) {
            $inst[$i] = isset($sortedInstallments[$i]) ? MoneyAmount::formatMoneyDisplay((float) $sortedInstallments[$i]->amount) : '';
        }

        return response()->json([
            'found' => true,
            'tuition_total' => MoneyAmount::formatMoneyDisplay((float) MoneyAmount::centsToDecimal($grossCents)),
            'discount_amount' => MoneyAmount::formatMoneyDisplay((float) MoneyAmount::centsToDecimal($discountCents)),
            'as_semester_installments' => true,
            'installment_1' => $inst[0],
            'installment_2' => $inst[1],
            'installment_3' => $inst[2],
        ]);
    }

    public function generateStudents(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $batchId = $request->integer('batch_id');
        $yearId = $request->integer('academic_year_id');
        $semesterKey = trim((string) $request->query('semester_key', ''));
        $q = trim((string) $request->query('q', ''));

        if ($q === '' && $batchId <= 0) {
            return response()->json([]);
        }

        $includeTransferred = $request->boolean('include_transferred');

        $query = StudentBatchEnrollment::query()
            ->select('student_batch_enrollments.*');
        StudentSearch::joinActiveStudentsOnEnrollment($query, $instituteId)
            ->with([
                'student:id,institute_id,full_name,admission_no',
                'batch:id,institute_id,academic_year_id,academic_level_id,semester_term,name',
                'batch.academicLevel',
                'batch.academicYear',
            ]);

        if ($batchId > 0) {
            Batch::query()->where('institute_id', $instituteId)->findOrFail($batchId);
            $query->where('student_batch_enrollments.batch_id', $batchId);
        } else {
            $query->join('batches', 'batches.id', '=', 'student_batch_enrollments.batch_id')
                ->where('batches.institute_id', $instituteId)
                ->where('batches.is_active', true);
            if ($yearId > 0) {
                $query->where('batches.academic_year_id', $yearId);
            }
            if ($semesterKey !== '') {
                $parts = explode(':', $semesterKey, 2);
                $levelId = (int) ($parts[0] ?? 0);
                $term = $parts[1] ?? '';
                if ($levelId > 0) {
                    $query->where('batches.academic_level_id', $levelId);
                }
                if ($term !== '') {
                    $query->where('batches.semester_term', $term);
                } else {
                    $query->where(function ($w): void {
                        $w->whereNull('batches.semester_term')->orWhere('batches.semester_term', '');
                    });
                }
            }
        }

        if ($includeTransferred) {
            $query->where(function ($statusQuery): void {
                $statusQuery
                    ->where(function ($active): void {
                        $active->where('student_batch_enrollments.status', 'active')
                            ->whereNull('student_batch_enrollments.left_on');
                    })
                    ->orWhere('student_batch_enrollments.status', 'transferred');
            });
        } else {
            $query->where('student_batch_enrollments.status', 'active')
                ->whereNull('student_batch_enrollments.left_on');
        }

        if ($q !== '') {
            StudentSearch::applyToEnrollmentQuery($query, $q, joinedStudents: true);
        }

        $enrollments = $query->orderByRollNo()->limit(150)->get();
        $withTuitionIds = $this->enrollmentIdsWithIndividualSemesterTuition(
            $instituteId,
            $enrollments->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
        );

        $rows = $enrollments->map(function (StudentBatchEnrollment $e) use ($withTuitionIds): array {
            $batch = $e->batch;

            return [
                'student_id' => $e->student_id,
                'enrollment_id' => $e->id,
                'batch_id' => $e->batch_id,
                'batch_label' => $batch?->displayLabel() ?? '',
                'full_name' => $e->student?->full_name ?? '',
                'roll_no' => $e->roll_no,
                'roll_display' => StudentRoll::display($e->roll_no),
                'admission_no' => $e->student?->admission_no,
                'enrollment_status' => (string) $e->status,
                'has_semester_tuition' => in_array((int) $e->id, $withTuitionIds, true),
            ];
        })->values();

        return response()->json($rows);
    }

    public function generateBulk(): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
        $feeBatchesJson = $this->feeGenerateBatchesPayload($batches);

        return view('lms.fees.generate-bulk', [
            'academicYears' => AcademicYear::query()
                ->where('institute_id', $instituteId)
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->get(),
            'feeGenerateInitial' => array_merge($this->feeGenerateAlpineInitial($feeBatchesJson), [
                'bulkStudentsUrl' => route('fees.generate.bulk.students'),
                'includeTransferred' => (bool) old('include_transferred', false),
            ]),
        ]);
    }

    public function generateBulkStudents(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $batchId = $request->integer('batch_id');
        if (! $batchId) {
            return response()->json([]);
        }
        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($batchId);
        $includeTransferred = $request->boolean('include_transferred');
        $enrollments = $this->advanceEnrollments->enrollmentsForBulkFeePosting($batch, $includeTransferred);

        $prefillByEnrollmentId = $this->bulkTuitionPrefillByEnrollmentIds(
            $instituteId,
            $enrollments->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
        );
        $rows = $enrollments
            ->map(static function (StudentBatchEnrollment $e) use ($prefillByEnrollmentId): array {
                $prefill = $prefillByEnrollmentId[$e->id] ?? null;

                return [
                    'student_id' => $e->student_id,
                    'full_name' => $e->student?->full_name ?? '',
                    'roll_display' => StudentRoll::display($e->roll_no),
                    'enrollment_status' => (string) $e->status,
                    'prefill_total' => $prefill['gross'] ?? null,
                    'prefill_concession' => $prefill['discount'] ?? '0.00',
                ];
            })
            ->values();

        return response()->json($rows);
    }

    public function generateBulkStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'tuition_total' => ['required', 'string', 'max:40'],
            'due_on' => ['nullable', 'date'],
            'include_transferred' => ['nullable', 'boolean'],
            'concessions' => ['nullable', 'array'],
            'concessions.*' => ['nullable', 'string', 'max:40'],
        ]);

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['batch_id']);
        $includeTransferred = $request->boolean('include_transferred');
        $grossCents = MoneyAmount::parseToCents($data['tuition_total'] ?? '');
        if ($grossCents === null || $grossCents <= 0) {
            return back()->withErrors(['tuition_total' => 'Enter a valid total fee amount for the class.'])->withInput();
        }

        $enrollments = $this->advanceEnrollments
            ->enrollmentsForBulkFeePosting($batch, $includeTransferred)
            ->load('student');
        if ($enrollments->isEmpty()) {
            return back()->withErrors([
                'batch_id' => $includeTransferred
                    ? 'This section has no active or transferred students to post tuition for.'
                    : 'This section has no active students.',
            ])->withInput();
        }

        $concessionsIn = $data['concessions'] ?? [];
        $perStudent = [];
        foreach ($enrollments as $enrollment) {
            $sid = (int) $enrollment->student_id;
            $raw = $concessionsIn[(string) $sid] ?? $concessionsIn[$sid] ?? '0';
            $concCents = MoneyAmount::parseToCents(trim((string) $raw)) ?? 0;
            if ($concCents < 0) {
                return back()->withErrors(['concessions' => 'Concession cannot be negative (student #'.$sid.').'])->withInput();
            }
            if ($concCents > $grossCents) {
                return back()->withErrors(['concessions' => 'Concession cannot exceed total fee for '.$enrollment->student?->full_name.'.'])->withInput();
            }
            $finalCents = $grossCents - $concCents;
            if ($finalCents < 0) {
                return back()->withErrors(['concessions' => 'Invalid concession for '.$enrollment->student?->full_name.'.'])->withInput();
            }
            $perStudent[$sid] = [
                'enrollment' => $enrollment,
                'discount_cents' => $concCents,
                'final_cents' => $finalCents,
            ];
        }

        $enrollmentIds = $enrollments->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $hasPaidOrAllocatedBulk = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->where('batch_id', $batch->id)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->where('source', 'semester_installment')
            ->where('meta->bulk_semester_fee', true)
            ->where(function ($q) {
                $q->whereRaw('COALESCE(paid_amount, 0) > 0')
                    ->orWhereHas('allocations.payment', fn ($p) => $p->whereNull('voided_at'));
            })
            ->exists();
        if ($hasPaidOrAllocatedBulk) {
            return back()->withErrors([
                'batch_id' => 'This section already has bulk semester tuition lines with money received or allocated to receipts. Void or adjust those first, then run bulk again—or use individual fee tools for changes.',
            ])->withInput();
        }

        $baseTitle = 'Semester tuition';
        $dueOn = $data['due_on'] ?? null;
        $posted = 0;
        $removedPriorBulk = 0;
        $fullConcessionStudents = 0;

        DB::transaction(function () use ($perStudent, $batch, $instituteId, $baseTitle, $grossCents, $dueOn, $enrollmentIds, &$posted, &$removedPriorBulk, &$fullConcessionStudents): void {
            $staleBulk = FeeCharge::query()
                ->where('institute_id', $instituteId)
                ->where('batch_id', $batch->id)
                ->whereIn('enrollment_id', $enrollmentIds)
                ->where('source', 'semester_installment')
                ->where('meta->bulk_semester_fee', true)
                ->whereRaw('COALESCE(paid_amount, 0) <= 0')
                ->whereDoesntHave('allocations', fn ($q) => $q->whereHas('payment', fn ($p) => $p->whereNull('voided_at')))
                ->lockForUpdate()
                ->orderBy('id')
                ->get();
            foreach ($staleBulk as $old) {
                $this->ledger->postChargeVoid(
                    $old,
                    'Replaced by a new bulk semester tuition posting for '.$batch->displayLabel().'.'
                );
                $old->delete();
                $removedPriorBulk++;
            }

            foreach ($perStudent as $row) {
                /** @var StudentBatchEnrollment $enrollment */
                $enrollment = $row['enrollment'];
                $discountCents = $row['discount_cents'];
                $finalCents = $row['final_cents'];
                if ($finalCents <= 0) {
                    $fullConcessionStudents++;
                    $parts = StudentAdmissionFeeSnapshot::fullWaiverInstallmentParts();
                } else {
                    $parts = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents($finalCents);
                    if ($parts === null || $parts === []) {
                        continue;
                    }
                }
                foreach ($parts as $idx => $part) {
                    if (! is_array($part)) {
                        continue;
                    }
                    $instLabel = trim((string) ($part['label'] ?? '')) ?: 'Installment '.($idx + 1);
                    $amountStr = trim((string) ($part['amount'] ?? ''));
                    $partCents = MoneyAmount::parseToCents($amountStr);
                    if ($partCents === null || $partCents < 0) {
                        continue;
                    }
                    if ($partCents === 0 && $finalCents > 0) {
                        continue;
                    }
                    $title = $baseTitle.' – '.$instLabel;
                    $charge = FeeCharge::query()->create([
                        'institute_id' => $instituteId,
                        'student_id' => $enrollment->student_id,
                        'enrollment_id' => $enrollment->id,
                        'batch_id' => $batch->id,
                        'fee_package_id' => null,
                        'source' => 'semester_installment',
                        'title' => $title,
                        'due_on' => $dueOn,
                        'amount' => MoneyAmount::centsToDecimal($partCents),
                        'paid_amount' => 0,
                        'status' => 'open',
                        'meta' => [
                            'semester_fee_base_title' => $baseTitle,
                            'semester_fee_gross_cents' => $grossCents,
                            'semester_fee_discount_cents' => $discountCents,
                            'semester_fee_final_cents' => $finalCents,
                            'installment_index' => $idx,
                            'installment_label' => $instLabel,
                            'installment' => $instLabel,
                            'bulk_semester_fee' => true,
                        ],
                    ]);
                    $this->ledger->postCharge($charge);
                    $posted++;
                }
            }
        });

        $nStudents = $enrollments->count();
        $withInstallments = $nStudents - $fullConcessionStudents;
        $parts = [];
        if ($removedPriorBulk > 0) {
            $parts[] = 'removed '.$removedPriorBulk.' prior unpaid bulk tuition line(s) for this section';
        }
        if ($posted > 0) {
            $parts[] = $posted.' tuition installment line(s) for '.$withInstallments.' student(s)';
        }
        if ($fullConcessionStudents > 0) {
            $parts[] = $fullConcessionStudents.' student(s) with full (100%) concession — zero-amount installment lines on ledger';
        }
        $summary = $parts !== [] ? implode('; ', $parts) : 'No tuition charges posted';
        $status = 'Bulk semester tuition in '.$batch->displayLabel().': '.$summary.'.';

        return redirect()
            ->route('fees.generate.bulk')
            ->with('status', $status);
    }

    public function installments(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $studentId = $request->integer('student_id');
        $charges = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->with(['student', 'enrollment.batch'])
            ->when($request->filled('batch_id'), fn ($q) => $q->where('batch_id', $request->integer('batch_id')))
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->orderBy('due_on')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('lms.fees.installments', [
            'charges' => $charges,
            'batches' => Batch::forDropdown($instituteId),
            'students' => Student::query()->where('institute_id', $instituteId)->orderByRollNo()->get(),
            'batchId' => $request->integer('batch_id'),
            'studentId' => $studentId,
        ]);
    }

    public function installmentsUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'charge_id' => ['required', 'integer', 'exists:fee_charges,id'],
            'due_on' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
        $charge = FeeCharge::query()->findOrFail($data['charge_id']);
        $charge->update([
            'due_on' => $data['due_on'] ?? null,
            'amount' => $data['amount'],
            'status' => ((float) $charge->paid_amount >= (float) $data['amount']) ? 'paid' : (((float) $charge->paid_amount > 0) ? 'partial' : 'open'),
        ]);

        return back()->with('status', 'Installment updated.');
    }

    public function funds(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        return view('lms.fees.funds', [
            'funds' => FeeFund::query()->where('institute_id', $instituteId)->orderBy('name')->get(),
            ...$this->commonFormData(),
        ]);
    }

    public function fundTypeStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $name = trim((string) $data['name']);
        if ($name === '') {
            return back()->withErrors(['name' => 'Fund type name is required.'])->withInput();
        }

        FeeFund::query()->updateOrCreate(
            ['institute_id' => $instituteId, 'name' => $name],
            [
                'default_amount' => (float) ($data['default_amount'] ?? 0),
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        return back()->with('status', 'Fund type saved.');
    }

    public function fundTypeUpdate(Request $request, FeeFund $fund): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        abort_unless((int) $fund->institute_id === (int) $instituteId, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $name = trim((string) $data['name']);
        if ($name === '') {
            return back()->withErrors(['name' => 'Fund type name is required.'])->withInput();
        }

        $exists = FeeFund::query()
            ->where('institute_id', $instituteId)
            ->where('name', $name)
            ->where('id', '!=', $fund->id)
            ->exists();
        if ($exists) {
            return back()->withErrors(['name' => 'Another fund type with this name already exists.'])->withInput();
        }

        $fund->update([
            'name' => $name,
            'default_amount' => (float) $data['default_amount'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Fund type updated.');
    }

    public function fundsStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'target_type' => ['required', 'string', 'in:student,batch'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'billing_batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'fee_fund_id' => ['required', 'integer', 'exists:fee_funds,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'due_on' => ['nullable', 'date'],
        ]);
        if ($data['target_type'] === 'student' && ! ($data['student_id'] ?? null)) {
            return back()->withErrors(['student_id' => 'Select student for student target.'])->withInput();
        }
        if ($data['target_type'] === 'batch' && ! ($data['batch_id'] ?? null)) {
            return back()->withErrors(['batch_id' => 'Select batch for batch target.'])->withInput();
        }
        $fund = FeeFund::query()->where('institute_id', $instituteId)->findOrFail((int) $data['fee_fund_id']);
        $amount = isset($data['amount']) ? (float) $data['amount'] : (float) $fund->default_amount;

        if ($data['target_type'] === 'student') {
            $student = Student::query()->where('institute_id', $instituteId)->findOrFail($data['student_id']);
            $billingBatchId = isset($data['billing_batch_id']) ? (int) $data['billing_batch_id'] : 0;
            if ($billingBatchId > 0) {
                $targetBatch = Batch::query()->where('institute_id', $instituteId)->findOrFail($billingBatchId);
                $current = $student->currentEnrollment;
                if ($current !== null && (int) $current->batch_id === (int) $targetBatch->id) {
                    return back()->withErrors(['billing_batch_id' => 'This is already the student’s current section — leave “Bill to semester” blank to post there.'])->withInput();
                }
                $enrollment = $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $targetBatch);
            } else {
                $enrollment = $student->currentEnrollment;
                if (! $enrollment) {
                    return back()->withErrors(['student_id' => 'Selected student has no active enrollment. Pick “Bill to semester” for a future batch, or assign the student to a section first.'])->withInput();
                }
            }
            $charge = FeeCharge::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'batch_id' => $enrollment->batch_id,
                'fee_fund_id' => $fund->id,
                'source' => 'fund',
                'title' => $fund->name,
                'due_on' => $data['due_on'] ?? null,
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => 'open',
            ]);
            $this->ledger->postCharge($charge);

            $suffix = $billingBatchId > 0 ? ' (posted against selected semester / advance billing).' : '';

            return back()->with('status', 'Semester fund charge posted for selected student.'.$suffix);
        }

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['batch_id']);
        $enrollments = $batch->activeEnrollments()->get();
        DB::transaction(function () use ($enrollments, $fund, $data, $instituteId, $batch): void {
            foreach ($enrollments as $enrollment) {
                $charge = FeeCharge::query()->create([
                    'institute_id' => $instituteId,
                    'student_id' => $enrollment->student_id,
                    'enrollment_id' => $enrollment->id,
                    'batch_id' => $batch->id,
                    'fee_fund_id' => $fund->id,
                    'source' => 'fund',
                    'title' => $fund->name,
                    'due_on' => $data['due_on'] ?? null,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'status' => 'open',
                ]);
                $this->ledger->postCharge($charge);
            }
        });

        return back()->with('status', 'Semester fund charge posted for '.$enrollments->count().' students.');
    }

    public function classFunds(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        return view('lms.fees.class-funds', [
            ...$this->commonFormData(),
            'academicYears' => AcademicYear::query()
                ->where('institute_id', $instituteId)
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->get(),
            'batches' => Batch::forDropdown($instituteId),
        ]);
    }

    public function classFundsStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'target_type' => ['required', 'string', 'in:student,batch'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'fund_rows' => ['required', 'array', 'min:1'],
            'fund_rows.*.fee_fund_id' => ['required', 'integer', 'exists:fee_funds,id'],
            'fund_rows.*.amount' => ['nullable', 'numeric', 'min:0'],
            'due_on' => ['nullable', 'date'],
        ]);

        $batchId = $data['batch_id'] ?? null;
        $studentId = $data['student_id'] ?? null;
        if (! $batchId) {
            return back()->withErrors(['batch_id' => 'Select semester/class first.'])->withInput();
        }

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($batchId);
        if (! empty($data['academic_year_id']) && (int) $batch->academic_year_id !== (int) $data['academic_year_id']) {
            return back()->withErrors(['batch_id' => 'Selected semester does not belong to selected year.'])->withInput();
        }
        if (! empty($data['academic_level_id']) && (int) $batch->academic_level_id !== (int) $data['academic_level_id']) {
            return back()->withErrors(['academic_level_id' => 'Selected programme does not match the chosen section.'])->withInput();
        }

        if ($data['target_type'] === 'student') {
            if (! $studentId) {
                return back()->withErrors(['student_id' => 'Select student for individual posting.'])->withInput();
            }

            $student = Student::query()->where('institute_id', $instituteId)->findOrFail((int) $studentId);
            $enrollment = $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $batch);

            $enrollments = collect([$enrollment]);
        } else {
            $enrollments = $batch->activeEnrollments()->get();
            if ($enrollments->isEmpty()) {
                return back()->withErrors(['batch_id' => 'No active students found in selected semester.'])->withInput();
            }
        }

        $fundRows = collect($data['fund_rows'] ?? [])
            ->filter(fn ($row): bool => is_array($row) && ! empty($row['fee_fund_id']))
            ->values();

        if ($fundRows->isEmpty()) {
            return back()->withErrors(['fund_rows' => 'Add at least one fund row.'])->withInput();
        }

        $fundById = FeeFund::query()
            ->where('institute_id', $instituteId)
            ->whereIn('id', $fundRows->pluck('fee_fund_id')->map(fn ($id) => (int) $id)->all())
            ->get()
            ->keyBy('id');

        $postedRows = 0;
        DB::transaction(function () use ($enrollments, $fundRows, $fundById, $data, $instituteId, $batch, &$postedRows): void {
            foreach ($enrollments as $enrollment) {
                foreach ($fundRows as $row) {
                    $fund = $fundById->get((int) $row['fee_fund_id']);
                    if (! $fund) {
                        continue;
                    }
                    $amount = isset($row['amount']) && $row['amount'] !== null && $row['amount'] !== ''
                        ? (float) $row['amount']
                        : (float) $fund->default_amount;
                    if ($amount <= 0) {
                        continue;
                    }

                    $charge = FeeCharge::query()->create([
                        'institute_id' => $instituteId,
                        'student_id' => $enrollment->student_id,
                        'enrollment_id' => $enrollment->id,
                        'batch_id' => $batch->id,
                        'fee_fund_id' => $fund->id,
                        'source' => 'fund',
                        'title' => $fund->name,
                        'due_on' => $data['due_on'] ?? null,
                        'amount' => $amount,
                        'paid_amount' => 0,
                        'status' => 'open',
                    ]);
                    $this->ledger->postCharge($charge);
                    $postedRows++;
                }
            }
        });

        $targetText = $data['target_type'] === 'student' ? 'student' : 'students';

        return back()->with('status', 'Posted '.$postedRows.' fund charge(s) for '.$enrollments->count().' '.$targetText.'.');
    }

    public function classFundsRemove(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'target_type' => ['required', 'string', 'in:student,batch'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_level_id' => ['nullable', 'integer', 'exists:academic_levels,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'removal_fund_rows' => ['required', 'array', 'min:1'],
            'removal_fund_rows.*.fee_fund_id' => ['required', 'integer', 'exists:fee_funds,id'],
        ]);

        $batchId = $data['batch_id'] ?? null;
        $studentId = $data['student_id'] ?? null;
        if (! $batchId) {
            return back()->withErrors(['batch_id' => 'Select semester/class first.'])->withInput();
        }

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($batchId);
        if (! empty($data['academic_year_id']) && (int) $batch->academic_year_id !== (int) $data['academic_year_id']) {
            return back()->withErrors(['batch_id' => 'Selected semester does not belong to selected year.'])->withInput();
        }
        if (! empty($data['academic_level_id']) && (int) $batch->academic_level_id !== (int) $data['academic_level_id']) {
            return back()->withErrors(['academic_level_id' => 'Selected programme does not match the chosen section.'])->withInput();
        }

        if ($data['target_type'] === 'student') {
            if (! $studentId) {
                return back()->withErrors(['student_id' => 'Select student for individual removal.'])->withInput();
            }

            $enrollment = $this->advanceEnrollments->firstBillableInBatch((int) $studentId, (int) $batch->id);

            if (! $enrollment) {
                return back()->withErrors(['student_id' => 'No active or advance-billing placement for this student in the selected semester.'])->withInput();
            }

            $enrollments = collect([$enrollment]);
        } else {
            $enrollments = $batch->activeEnrollments()->get();
            if ($enrollments->isEmpty()) {
                return back()->withErrors(['batch_id' => 'No active students found in selected semester.'])->withInput();
            }
        }

        $fundRows = collect($data['removal_fund_rows'] ?? [])
            ->filter(fn ($row): bool => is_array($row) && ! empty($row['fee_fund_id']))
            ->values();

        if ($fundRows->isEmpty()) {
            return back()->withErrors(['removal_fund_rows' => 'Add at least one fund to remove.'])->withInput();
        }

        $fundIds = $fundRows->pluck('fee_fund_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $fundsOk = FeeFund::query()
            ->where('institute_id', $instituteId)
            ->whereIn('id', $fundIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if (count($fundsOk) !== count($fundIds)) {
            return back()->withErrors(['removal_fund_rows' => 'One or more fund types are invalid for this institute.'])->withInput();
        }

        $enrollmentIds = $enrollments->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $removed = 0;
        $skippedPaid = 0;

        DB::transaction(function () use ($instituteId, $batch, $enrollmentIds, $fundIds, &$removed, &$skippedPaid): void {
            foreach ($fundIds as $fundId) {
                $charges = FeeCharge::query()
                    ->where('institute_id', $instituteId)
                    ->where('batch_id', $batch->id)
                    ->where('source', 'fund')
                    ->where('fee_fund_id', $fundId)
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->where(function ($q): void {
                        $q->whereNull('meta->admission_seed')
                            ->orWhere('meta->admission_seed', false);
                    })
                    ->lockForUpdate()
                    ->orderBy('id')
                    ->get();

                foreach ($charges as $charge) {
                    if ((float) $charge->paid_amount > 0 || $charge->allocations()->exists()) {
                        $skippedPaid++;

                        continue;
                    }
                    $this->ledger->postChargeVoid($charge, 'Removed via whole class semester funds.');
                    $charge->delete();
                    $removed++;
                }
            }
        });

        $parts = ['Removed '.$removed.' unpaid fund charge(s).'];
        if ($skippedPaid > 0) {
            $parts[] = $skippedPaid.' charge(s) were skipped (money already received or allocated to a receipt).';
        }

        return back()->with('status', implode(' ', $parts));
    }

    public function destroyStudentFundCharge(Request $request, Student $student, FeeCharge $charge): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $this->assertStudentFundChargeInScope($instituteId, $student, $charge);
        if ($this->fundChargeDeleteBlocked($charge)) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'This fund charge cannot be removed while it has money received or is allocated to an active (non-voided) receipt.']);
        }

        DB::transaction(function () use ($charge): void {
            $locked = FeeCharge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();
            $this->ledger->postChargeVoid($locked, 'Fund charge removed from student fee ledger.');
            $locked->delete();
        });

        return $this->redirectAfterStudentFundChargeAction($request, $student, 'Fund charge removed.');
    }

    public function updateStudentFundCharge(Request $request, Student $student, FeeCharge $charge): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $this->assertStudentFundChargeInScope($instituteId, $student, $charge);

        $data = $request->validate([
            'amount' => ['required', 'string', 'max:40'],
            'amount_basis' => ['nullable', 'string', 'in:total,remaining'],
            'due_on' => ['nullable', 'date'],
        ]);

        $amountUpdateBlocked = $this->fundChargeAmountUpdateBlocked($charge);
        $fromEditFunds = $request->input('_return') === 'edit-funds';

        if ($fromEditFunds && $amountUpdateBlocked) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'Fully paid fund charges cannot be edited here.']);
        }

        $paidCents = MoneyAmount::parseToCents((string) $charge->paid_amount) ?? 0;
        $amountBasis = ($data['amount_basis'] ?? 'total') === 'remaining' && $paidCents > 0
            ? 'remaining'
            : 'total';
        $inputCents = MoneyAmount::parseToCents(trim($data['amount']));
        if ($inputCents === null || $inputCents < 0) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'Enter a valid fund amount.']);
        }
        if ($amountBasis === 'remaining' && $inputCents <= 0) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'Outstanding amount must be greater than zero.']);
        }
        if ($amountBasis === 'total' && $inputCents <= 0) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'Enter a valid fund amount greater than zero.']);
        }

        $amountCents = $amountBasis === 'remaining' ? $paidCents + $inputCents : $inputCents;
        if ($amountCents < $paidCents) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'Amount cannot be less than already paid ('.MoneyAmount::formatMoneyDisplay((float) $charge->paid_amount).').']);
        }

        $newAmountStr = MoneyAmount::centsToDecimal($amountCents);
        $newDue = array_key_exists('due_on', $data)
            ? ($data['due_on'] ?: null)
            : $charge->due_on?->toDateString();
        $dueSame = ($charge->due_on === null && $newDue === null)
            || ($charge->due_on !== null && $newDue !== null && $charge->due_on->toDateString() === (string) $newDue);
        $amountSame = MoneyAmount::parseToCents((string) $charge->amount) === MoneyAmount::parseToCents($newAmountStr);

        if ($amountUpdateBlocked && ! $amountSame) {
            return $this->redirectAfterStudentFundChargeAction($request, $student)
                ->withErrors(['fund' => 'This fund charge is fully paid — only the due date can be changed.']);
        }

        if ($amountSame && $dueSame) {
            return $this->redirectAfterStudentFundChargeAction($request, $student, 'No changes to fund charge.');
        }

        if ($amountUpdateBlocked && ! $dueSame) {
            DB::transaction(function () use ($charge, $newDue): void {
                $locked = FeeCharge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();
                $locked->update(['due_on' => $newDue]);
                $this->ledger->syncChargeDueDate($locked, $locked->due_on);
            });

            return $this->redirectAfterStudentFundChargeAction($request, $student, 'Fund due date updated.');
        }

        DB::transaction(function () use ($charge, $newAmountStr, $newDue, $dueSame): void {
            $locked = FeeCharge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();
            $paid = (float) $locked->paid_amount;
            $oldAmount = (float) $locked->amount;
            $newAmount = (float) $newAmountStr;
            $delta = round($newAmount - $oldAmount, 2);

            if (abs($delta) > 0.009) {
                $this->ledger->syncChargeAmount($locked, $newAmount);
            }

            $locked->update([
                'amount' => $newAmountStr,
                'due_on' => $newDue,
                'status' => $paid >= $newAmount ? 'paid' : ($paid > 0 ? 'partial' : 'open'),
            ]);

            if (! $dueSame) {
                $this->ledger->syncChargeDueDate($locked, $locked->due_on);
            }

            $this->ledger->collapseDuplicateUnpaidFundCharges((int) $locked->student_id);
        });

        return $this->redirectAfterStudentFundChargeAction($request, $student, 'Fund charge updated.');
    }

    public function editFunds(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $studentId = (int) $request->integer('student_id', 0);
        $selectedLabel = '';
        $selectedSection = '';

        if ($studentId > 0) {
            $student = Student::query()
                ->where('institute_id', $instituteId)
                ->with(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear'])
                ->find($studentId);
            if ($student !== null) {
                $enrollment = $student->currentEnrollment;
                $roll = StudentRoll::displayOrNull($enrollment?->roll_no);
                $selectedSection = (string) ($enrollment?->batch?->displayLabel() ?? '');
                $selectedLabel = trim(($roll !== null && $roll !== '—' ? $roll.' — ' : '').$student->full_name);
            } else {
                $studentId = 0;
            }
        }

        return view('lms.fees.edit-funds', [
            'editFundsInitial' => [
                'studentsUrl' => route('fees.receipts.students'),
                'chargesUrlTemplate' => route('fees.edit-funds.charges', ['student' => '__STUDENT__']),
                'studentId' => $studentId > 0 ? (string) $studentId : '',
                'selectedLabel' => $selectedLabel,
                'selectedSection' => $selectedSection,
            ],
        ]);
    }

    public function editFundsStudentCharges(Student $student): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        abort_unless((int) $student->institute_id === $instituteId, 404);

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('institute_id', $instituteId)
            ->where('source', 'fund')
            ->whereNotNull('fee_fund_id')
            ->with(['fund', 'enrollment.batch.academicLevel', 'enrollment.batch.academicYear', 'batch'])
            ->orderByDesc('due_on')
            ->orderByDesc('id')
            ->get();

        $rows = $charges->map(function (FeeCharge $charge) use ($student): array {
            $amount = (float) $charge->amount;
            $paid = (float) $charge->paid_amount;
            $remaining = max(0.0, $amount - $paid);
            $amountEditable = ! $this->fundChargeAmountUpdateBlocked($charge);
            $deleteBlocked = $this->fundChargeDeleteBlocked($charge);
            $batch = $charge->batch ?? $charge->enrollment?->batch;
            $fundName = trim((string) ($charge->fund?->name ?? $charge->title ?? 'Fund'));

            return [
                'id' => (int) $charge->id,
                'fund_name' => $fundName,
                'semester_label' => $batch?->displayLabel() ?? '—',
                'amount' => $amount,
                'amount_display' => MoneyAmount::formatMoneyDisplay($amount),
                'paid' => $paid,
                'paid_display' => MoneyAmount::formatMoneyDisplay($paid),
                'remaining' => $remaining,
                'remaining_display' => MoneyAmount::formatMoneyDisplay($remaining),
                'due_on_display' => $charge->due_on !== null ? LmsDate::format($charge->due_on) : '—',
                'status' => (string) $charge->status,
                'amount_basis' => 'total',
                'edit_amount' => $amount,
                'min_amount' => $paid,
                'min_amount_display' => MoneyAmount::formatMoneyDisplay($paid),
                'editable' => $amountEditable,
                'amount_editable' => $amountEditable,
                'deletable' => ! $deleteBlocked,
                'update_url' => route('students.fee-charges.update', [$student, $charge]),
                'destroy_url' => route('students.fee-charges.destroy', [$student, $charge]),
            ];
        })->values();

        return response()->json([
            'student_id' => (int) $student->id,
            'charges' => $rows,
        ]);
    }

    public function challans(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;

        return view('lms.fees.challans', [
            'batches' => Batch::forDropdown($instituteId),
        ]);
    }

    public function priorSemesterDues(Request $request): View|Response
    {
        $ctx = $this->priorSemesterDuesQueryContext($request);
        $rows = $this->buildPriorSemesterDuesRows($ctx['query']);

        if ($request->ajax()) {
            return response()->view('lms.fees.partials.prior-semester-dues-results', array_merge($ctx, [
                'rows' => $rows,
            ]));
        }

        return view('lms.fees.prior-semester-dues', array_merge($ctx, [
            'rows' => $rows,
        ]));
    }

    public function priorSemesterDuesExport(Request $request): Response|RedirectResponse
    {
        $ctx = $this->priorSemesterDuesQueryContext($request);
        $rows = $this->buildPriorSemesterDuesRows($ctx['query']);

        if ($rows === []) {
            return redirect()
                ->route('fees.prior-semester-dues', StudentRosterFilter::requestFilterParams($request))
                ->withErrors(['export' => 'No students with pending previous or current semester balances match these filters — nothing was exported.']);
        }

        $summaryParts = array_filter([
            $ctx['filterBatch'] !== null ? 'Section: '.$ctx['filterBatch']->displayLabel() : null,
            ($ctx['gender'] ?? '') !== '' ? 'Gender: '.ucfirst((string) $ctx['gender']) : null,
            $ctx['q'] !== '' ? 'Search: '.$ctx['q'] : null,
        ]);
        $spreadsheet = $this->priorSemesterArrears->buildListSpreadsheet($rows, implode(' · ', $summaryParts));
        $filename = 'prior-semester-dues-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return list<array{student: Student, summary: array<string, mixed>}>
     */
    private function buildPriorSemesterDuesRows(Builder $query): array
    {
        $currentInstallmentUpto = request()->filled('installment_upto')
            ? max(1, min(3, (int) request()->integer('installment_upto')))
            : null;
        $students = (clone $query)
            ->with(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear'])
            ->orderByRollNo()
            ->get();

        $rows = [];
        foreach ($students as $student) {
            $summary = $this->priorSemesterArrears->summarizeForStudent($student, $currentInstallmentUpto);
            if ($summary === null) {
                continue;
            }
            $rows[] = [
                'student' => $student,
                'summary' => $summary,
            ];
        }

        return $rows;
    }

    public function priorSemesterDuesShow(Request $request, Student $student): RedirectResponse
    {
        abort_if($this->priorSemesterDuesPresentationData($student) === null, 404);

        return redirect()->route('fees.prior-semester-dues.print', $student);
    }

    public function priorSemesterDuesPrint(Student $student): View
    {
        $presentation = $this->priorSemesterDuesPresentationData($student);
        abort_if($presentation === null, 404);

        return view('lms.fees.prior-semester-dues-print', $presentation);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function priorSemesterDuesPresentationData(Student $student): ?array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $student->institute_id === $instituteId, 404);

        $summary = $this->priorSemesterArrears->summarizeForStudent($student);
        if ($summary === null) {
            return null;
        }

        $enrollmentContext = $this->priorSemesterArrears->enrollmentContext($student);
        if ($enrollmentContext === null) {
            return null;
        }

        $ledgerData = app(StudentController::class)->feeLedgerPresentationData($student);
        $relevantEnrollmentIds = array_merge(
            $enrollmentContext['prior_enrollment_ids'],
            [$enrollmentContext['current_enrollment_id']],
        );

        $ledgerSections = collect($ledgerData['ledgerSections'])
            ->filter(fn (array $section): bool => in_array((int) $section['enrollment']->id, $relevantEnrollmentIds, true))
            ->map(function (array $section) use ($enrollmentContext): array {
                $section['is_current_semester'] = (int) $section['enrollment']->id === (int) $enrollmentContext['current_enrollment_id'];

                return $section;
            })
            ->values()
            ->all();

        $allowedSemesterLabels = [];
        foreach ($relevantEnrollmentIds as $enrollmentId) {
            $label = $enrollmentContext['semester_no_by_enrollment'][$enrollmentId] ?? null;
            if ($label !== null && $label !== '') {
                $allowedSemesterLabels[] = $label;
            }
        }

        $packageDetailsRows = collect($ledgerData['packageDetailsRows'] ?? [])
            ->filter(fn (array $row): bool => in_array($row['semester'] ?? '', $allowedSemesterLabels, true))
            ->values()
            ->all();

        $ledgerTotals = ['charged' => 0.0, 'allocated_on_charges' => 0.0, 'outstanding' => 0.0];
        foreach ($ledgerSections as $section) {
            foreach ($section['rows'] ?? [] as $row) {
                if (($row['kind'] ?? '') === 'charge') {
                    $ledgerTotals['charged'] += (float) ($row['due_amount'] ?? 0);
                }
                $ledgerTotals['allocated_on_charges'] += (float) ($row['received_amount'] ?? 0);
            }
        }
        $ledgerTotals['outstanding'] = max(0.0, $ledgerTotals['charged'] - $ledgerTotals['allocated_on_charges']);

        $currentEnrollment = $enrollmentContext['current_enrollment'];
        $currentEnrollment->loadMissing(['batch.academicLevel', 'batch.academicYear']);
        $student->load(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear']);

        return [
            'student' => $student,
            'summary' => $summary,
            'enrollmentContext' => $enrollmentContext,
            'ledgerSections' => $ledgerSections,
            'packageDetailsRows' => $packageDetailsRows,
            'ledgerTotals' => $ledgerTotals,
            'headerRoll' => $currentEnrollment->roll_no,
            'headerSemester' => $currentEnrollment->batch?->displayLabel() ?? '—',
            'currentSection' => $currentEnrollment->batch?->displayLabel() ?? '—',
        ];
    }

    /**
     * @return array{
     *     query: Builder,
     *     batchId: ?int,
     *     batchesForFilter: Collection,
     *     q: string,
     *     filterBatch: ?Batch,
     * }
     */
    protected function priorSemesterDuesQueryContext(Request $request): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $context = StudentRosterFilter::buildContext($request, $instituteId);
        $gender = StudentRosterFilter::parseGender($request);
        $q = $context['q'];
        $normRoll = StudentRoll::normalize($q);
        $rollLookup = $normRoll !== '' && $q !== '';

        $query = Student::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->whereHas('currentEnrollment');

        if ($q !== '') {
            StudentSearch::applyToStudentQuery($query, $q, [
                'institute_id' => $instituteId,
            ]);
        }

        StudentRosterFilter::applyGender($query, $gender);

        if (! $rollLookup) {
            StudentRosterFilter::applySection($query, $context['batchId']);
        }

        $installmentUpto = $request->filled('installment_upto')
            ? max(1, min(3, $request->integer('installment_upto')))
            : null;
        if ($installmentUpto !== null) {
            $context['filterQueryParams']['installment_upto'] = $installmentUpto;
        }

        return array_merge($context, [
            'query' => $query,
            'installmentUpto' => $installmentUpto,
        ]);
    }

    public function receiptsStudentsSearch(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $batchId = $this->resolveFeePickerBatchId($request, $instituteId);
        $q = trim((string) $request->query('q', ''));

        if ($batchId === null && $q === '') {
            return $this->feePickerJsonResponse([]);
        }

        $limit = $q !== '' ? StudentFeePickerService::SEARCH_LIMIT : StudentFeePickerService::BROWSE_LIMIT;

        return $this->feePickerJsonResponse(
            $this->studentFeePicker->searchRows($instituteId, $batchId, $q, $limit, false),
        );
    }

    public function challansStudentsInBatch(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $batchId = $this->resolveFeePickerBatchId($request, $instituteId);
        $q = trim((string) $request->query('q', ''));

        if ($batchId === null && $q === '') {
            return $this->feePickerJsonResponse([]);
        }

        $limit = $q !== '' ? StudentFeePickerService::SEARCH_LIMIT : StudentFeePickerService::BROWSE_LIMIT;

        return $this->feePickerJsonResponse(
            $this->studentFeePicker->searchRows($instituteId, $batchId, $q, $limit, true),
        );
    }

    public function challanPrintIndividual(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'due_on' => ['nullable', 'date'],
            'registration_fee' => ['nullable', 'integer', 'min:0'],
            'tuition_fee' => ['nullable', 'integer', 'min:0'],
            'college_fund' => ['nullable', 'integer', 'min:0'],
            'pu_fee' => ['nullable', 'integer', 'min:0'],
            'pakistan_bar_fee' => ['nullable', 'integer', 'min:0'],
            'exam_fee' => ['nullable', 'integer', 'min:0'],
            'fine' => ['nullable', 'integer', 'min:0'],
        ]);

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['batch_id']);
        $student = Student::query()->where('institute_id', $instituteId)->findOrFail((int) $data['student_id']);
        $enrollment = $this->advanceEnrollments->firstBillableInBatch((int) $student->id, (int) $batch->id)
            ?? $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $batch);
        $enrollment->load(['student', 'batch.academicLevel', 'batch.academicYear']);

        $lines = $this->challanPrint->individualLinesFromForm($request->only([
            'registration_fee',
            'tuition_fee',
            'college_fund',
            'pu_fee',
            'pakistan_bar_fee',
            'fine',
            'exam_fee',
        ]));
        $total = $this->challanPrint->totalForLines($lines);
        $challanNo = $this->challanPrint->challanNumberFromEnrollment($enrollment);

        return $this->challanPrintView(
            $enrollment->student,
            $enrollment,
            $batch,
            $challanNo,
            $lines,
            $total,
            $this->parseChallanDueForPrint($data['due_on'] ?? null)
        );
    }

    public function challanPrintBatch(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'installment' => ['required', 'integer', 'in:1,2,3'],
            'due_on' => ['nullable', 'date'],
        ]);

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($data['batch_id']);
        $installmentUpTo = (int) $data['installment'];
        $enrollments = $batch->activeEnrollments()->with(['student', 'batch.academicLevel', 'batch.academicYear'])->orderByRollNo()->get();
        if ($enrollments->isEmpty()) {
            abort(422, 'No active students in this batch.');
        }

        $sheets = [];
        foreach ($enrollments as $enrollment) {
            $lines = $this->challanPrint->batchHeaderLinesForEnrollment($enrollment, $batch, $installmentUpTo);
            $total = $this->challanPrint->totalForLines($lines);
            if ($total <= 0) {
                continue;
            }
            $sheets[] = [
                'student' => $enrollment->student,
                'enrollment' => $enrollment,
                'batch' => $batch,
                'challan_no' => $this->challanPrint->challanNumberFromEnrollment($enrollment),
                'lines' => $lines,
                'total' => $total,
            ];
        }

        if ($sheets === []) {
            abort(422, 'Nothing to print for this batch: no unpaid charges and no amounts from admission plans.');
        }

        return view('lms.fees.challan-print-batch', [
            'sheets' => $sheets,
            'dueOn' => $this->parseChallanDueForPrint($data['due_on'] ?? null),
        ]);
    }

    /**
     * @param  list<array{label: string, amount: int}>  $lines
     */
    private function challanPrintView(
        Student $student,
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        string $challanNo,
        array $lines,
        int $total,
        ?Carbon $dueOn = null,
    ): View {
        return view('lms.fees.challan-print', [
            'print' => [
                'student' => $student,
                'enrollment' => $enrollment,
                'batch' => $batch,
                'challan_no' => $challanNo,
                'lines' => $lines,
                'total_amount' => $total,
                'due_on' => $dueOn,
            ],
        ]);
    }

    private function parseChallanDueForPrint(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return Carbon::parse($date)->startOfDay();
    }

    public function challanPrint(FeeChallan $challan): View
    {
        $challan->load(['student', 'enrollment.batch.academicLevel', 'items']);

        return view('lms.fees.challan-print', compact('challan'));
    }

    public function monthlyChallan(): View
    {
        return view('lms.fees.monthly-challan', $this->commonFormData());
    }

    public function monthlyChallanStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
        $date = $data['month'].'-01';
        $request->merge([
            'title' => 'Semester fee '.date('M Y', strtotime($date)),
            'due_on' => date('Y-m-d', strtotime($date.' +15 days')),
            'source' => 'semester_fee',
            'batch_id' => $data['batch_id'] ?? null,
            'student_id' => $data['student_id'] ?? null,
        ]);

        return $this->generateStore($request);
    }

    public function receipts(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $defaultPaidOn = now()->toDateString();
        if ($request->filled('receipt_paid_on')) {
            $request->validate([
                'receipt_paid_on' => ['required', 'date'],
            ]);
            $defaultPaidOn = $request->date('receipt_paid_on')->toDateString();
        }

        $rawStudentId = $request->integer('student_id');
        $studentId = $rawStudentId > 0 ? $rawStudentId : null;
        $billingBatchId = $request->filled('billing_batch_id') ? $request->integer('billing_batch_id') : null;

        $selectedStudent = null;
        $receiptDuePayload = [];

        if ($studentId !== null) {
            $selectedStudent = Student::query()
                ->where('institute_id', $instituteId)
                ->whereKey($studentId)
                ->with([
                    'currentEnrollment.batch.academicLevel',
                    'currentEnrollment.batch.academicYear',
                ])
                ->first();

            if ($selectedStudent !== null) {
                $receiptDuePayload = $this->studentReceiptDueData($selectedStudent, $defaultPaidOn, $billingBatchId);
            }
        }

        $receiptSelectedStudentLabel = $selectedStudent !== null
            ? $this->receiptStudentPickerLabel($selectedStudent)
            : '';

        return view('lms.fees.receipts', array_merge([
            'defaultPaidOn' => $defaultPaidOn,
            'receiptSelectedStudentLabel' => $receiptSelectedStudentLabel,
            'selectedStudentSemester' => $selectedStudent !== null ? $this->receiptSemesterLabel($selectedStudent) : '',
            'filterStudentId' => $studentId,
            'selectedStudent' => $selectedStudent,
            'dueCharges' => collect(),
            'dueChargeSections' => [],
            'outstandingTotal' => 0.0,
            'outstandingGbpTotal' => 0,
            'outstandingPkrTotal' => 0,
            'hasGbpDue' => false,
        ], $receiptDuePayload));
    }

    public function receiptsStudentDueForm(Request $request, Student $student): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $student->institute_id === $instituteId, 404);

        $billingBatchId = $request->filled('billing_batch_id') ? $request->integer('billing_batch_id') : null;

        return view('lms.fees.partials.receipt-record-payment', array_merge(
            $this->studentReceiptDueData($student, null, $billingBatchId),
            ['inModal' => true],
        ));
    }

    public function receiptsPrepareAdvance(Request $request, Student $student): View|RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $student->institute_id === $instituteId, 404);

        $data = $request->validate([
            'billing_batch_id' => ['required', 'integer', 'exists:batches,id'],
            'post_tuition' => ['nullable', 'boolean'],
            'fund_rows' => ['nullable', 'array'],
            'fund_rows.*.fee_fund_id' => ['nullable', 'integer', 'exists:fee_funds,id'],
            'fund_rows.*.amount' => ['nullable', 'string', 'max:40'],
            'due_on' => ['nullable', 'date'],
        ]);

        // Future / inactive class batches are allowed — advance billing does not require the semester to be opened.
        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->findOrFail((int) $data['billing_batch_id']);

        $fundRows = [];
        foreach ((array) ($data['fund_rows'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $fundId = (int) ($row['fee_fund_id'] ?? 0);
            if ($fundId <= 0) {
                continue;
            }
            $fundRows[] = [
                'fee_fund_id' => $fundId,
                'amount' => $row['amount'] ?? null,
            ];
        }

        try {
            $result = $this->advanceSemesterBilling->prepareAdvanceBilling(
                $student,
                $batch,
                $request->boolean('post_tuition', true),
                $fundRows,
                $data['due_on'] ?? now()->toDateString(),
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['billing_batch_id' => $e->getMessage()]);
        }

        if ($request->boolean('modal')) {
            return view('lms.fees.partials.receipt-record-payment', array_merge(
                $this->studentReceiptDueData($student, null, (int) $batch->id),
                [
                    'inModal' => true,
                    'advanceStatusMessage' => $this->advancePrepareStatusMessage($result),
                ],
            ));
        }

        return redirect()
            ->route('fees.receipts', [
                'student_id' => $student->id,
                'billing_batch_id' => $batch->id,
            ])
            ->with('status', $this->advancePrepareStatusMessage($result));
    }

    /**
     * @param  array{tuition_lines_created: int, fund_lines_created: int, tuition_skipped: bool}  $result
     */
    private function advancePrepareStatusMessage(array $result): string
    {
        $parts = [];
        if ($result['tuition_skipped']) {
            $parts[] = 'Semester tuition was already on this advance placement — left unchanged.';
        } elseif ($result['tuition_lines_created'] > 0) {
            $parts[] = $result['tuition_lines_created'].' tuition installment line(s) posted for advance semester.';
        }
        if ($result['fund_lines_created'] > 0) {
            $parts[] = $result['fund_lines_created'].' fund line(s) posted.';
        }
        if ($parts === []) {
            return 'No new advance fee lines were needed (already posted or nothing selected).';
        }

        return implode(' ', $parts);
    }

    /**
     * @return array{
     *     selectedStudent: Student,
     *     dueCharges: Collection<int, FeeCharge>,
     *     dueChargeSections: list<array<string, mixed>>,
     *     selectedStudentSemester: string,
     *     defaultPaidOn: string,
     *     outstandingTotal: float,
     *     billingSemesterOptions: list<array<string, mixed>>,
     *     selectedBillingBatchId: ?int,
     *     advanceBillingPanel: array<string, mixed>,
     *     activeFunds: Collection<int, FeeFund>,
     * }
     */
    private function studentReceiptDueData(Student $student, ?string $defaultPaidOn = null, ?int $billingBatchId = null): array
    {
        $student->load([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
        ]);

        $enrollment = $student->currentEnrollment;
        if ($enrollment !== null) {
            $this->maybeSyncAdmissionChargesForReceipt($student, $enrollment);
        }

        $billingOptions = $this->advanceSemesterBilling->nextSemesterOptions($student);
        $validBillingIds = collect($billingOptions)->pluck('batch_id')->all();
        if ($billingBatchId !== null && $billingBatchId > 0 && ! in_array($billingBatchId, $validBillingIds, true)) {
            // Allow current batch id as "current semester" filter sentinel via null.
            if ($enrollment === null || (int) $enrollment->batch_id !== $billingBatchId) {
                $billingBatchId = null;
            }
        }

        $currentBatchId = $enrollment !== null ? (int) $enrollment->batch_id : null;
        $isAdvanceSelection = $billingBatchId !== null
            && $billingBatchId > 0
            && $currentBatchId !== null
            && $billingBatchId !== $currentBatchId;

        // Selecting a future semester immediately posts installment rows (idempotent) so the pay window is complete.
        if ($isAdvanceSelection) {
            $targetBatch = Batch::query()
                ->where('institute_id', (int) $student->institute_id)
                ->find($billingBatchId);
            if ($targetBatch !== null) {
                try {
                    $this->advanceSemesterBilling->prepareAdvanceBilling(
                        $student,
                        $targetBatch,
                        true,
                        [],
                        now()->toDateString(),
                    );
                } catch (\InvalidArgumentException) {
                    // Leave dues as-is; UI still shows whatever is already posted.
                }
            }
            // Refresh option flags after posting.
            $billingOptions = $this->advanceSemesterBilling->nextSemesterOptions($student);
        }

        $dueCharges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['open', 'partial'])
            ->with(['enrollment.batch.academicLevel', 'enrollment.batch.academicYear', 'fund'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();
        $dueCharges = $this->visibleReceiptCharges($dueCharges)->values();

        // When a next semester is selected, keep current-semester dues and append that semester's lines.
        if ($isAdvanceSelection) {
            $allowedBatchIds = array_values(array_filter([$currentBatchId, $billingBatchId]));
            $dueCharges = $dueCharges
                ->filter(function (FeeCharge $c) use ($allowedBatchIds): bool {
                    $batchId = (int) ($c->batch_id ?? 0);
                    if ($batchId <= 0) {
                        $batchId = (int) ($c->enrollment?->batch_id ?? 0);
                    }

                    return in_array($batchId, $allowedBatchIds, true);
                })
                ->values();
        }

        $dueCharges->each(function (FeeCharge $charge): void {
            $charge->setAttribute('display_title', $this->receiptChargeDisplayTitle($charge));
        });

        $outstandingTotals = GbpFeeCharge::outstandingTotals($dueCharges);

        $selectedOption = collect($billingOptions)->firstWhere('batch_id', $billingBatchId);
        $suggestedTuition = $this->advanceSemesterBilling->suggestedTuitionCents($student);
        $advancePanel = [
            'show' => $isAdvanceSelection,
            'batch_id' => $billingBatchId,
            'has_tuition' => (bool) ($selectedOption['has_tuition'] ?? false),
            'label' => (string) ($selectedOption['label'] ?? ''),
            'suggested_gross' => $suggestedTuition['gross'] ?? null,
            'suggested_discount' => $suggestedTuition['discount'] ?? null,
            'suggested_final' => $suggestedTuition['final'] ?? null,
        ];

        $activeFunds = FeeFund::query()
            ->where('institute_id', (int) $student->institute_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return [
            'selectedStudent' => $student,
            'dueCharges' => $dueCharges,
            'dueChargeSections' => $this->buildDueChargeSections($student, $dueCharges),
            'selectedStudentSemester' => $this->receiptSemesterLabel($student),
            'defaultPaidOn' => $defaultPaidOn ?? now()->toDateString(),
            'outstandingTotal' => $outstandingTotals['pkr'],
            'outstandingGbpTotal' => $outstandingTotals['gbp'],
            'outstandingPkrTotal' => $outstandingTotals['pkr'],
            'hasGbpDue' => GbpFeeCharge::collectionHasGbp($dueCharges),
            'billingSemesterOptions' => $billingOptions,
            'selectedBillingBatchId' => $billingBatchId,
            'advanceBillingPanel' => $advancePanel,
            'activeFunds' => $activeFunds,
            'currentBatchId' => $currentBatchId,
            'prepareAdvanceUrl' => route('fees.receipts.prepare-advance', $student),
            'dueFormBaseUrl' => route('fees.receipts.due-form', $student),
            'receiptsPageUrl' => route('fees.receipts', ['student_id' => $student->id]),
        ];
    }

    private function feePickerJsonResponse(array $rows): JsonResponse
    {
        return response()
            ->json($rows)
            ->header('Cache-Control', 'private, max-age=3');
    }

    private function resolveFeePickerBatchId(Request $request, int $instituteId): ?int
    {
        if (! $request->filled('batch_id')) {
            return null;
        }

        $batchId = $request->integer('batch_id');
        $exists = Batch::query()
            ->where('institute_id', $instituteId)
            ->whereKey($batchId)
            ->exists();

        return $exists ? $batchId : null;
    }

    private function maybeSyncAdmissionChargesForReceipt(Student $student, StudentBatchEnrollment $enrollment): void
    {
        $hasCharges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->exists();

        if ($hasCharges) {
            return;
        }

        $this->admissionFeeCharges->syncAdmissionCharges(
            $student,
            $enrollment,
            AdmissionFeeChargeService::semesterTuitionBlocksAdmissionInstallmentSeed($enrollment),
        );
    }

    private function receiptSemesterLabel(Student $student): string
    {
        $enrollment = $student->currentEnrollment;
        if ($enrollment === null || $enrollment->batch === null) {
            return 'No active semester';
        }
        $batch = $enrollment->batch;

        return $batch->displayLabel();
    }

    private function receiptStudentPickerLabel(Student $student): string
    {
        $enrollment = $student->currentEnrollment;
        $roll = StudentRoll::display($enrollment?->roll_no ?? '');
        $parts = [];
        if ($roll !== '—' && $roll !== '') {
            $parts[] = $roll;
        }
        $parts[] = $student->full_name;

        return implode(' — ', array_filter($parts, fn (string $p): bool => $p !== ''));
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return Collection<int, FeeCharge>
     */
    private function visibleReceiptCharges(Collection $charges): Collection
    {
        return $charges
            ->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0)
            ->flatMap(function (Collection $group): Collection {
                $hasInstallments = $group->contains(function (FeeCharge $c): bool {
                    $source = (string) $c->source;

                    return str_contains($source, 'installment') || $source === 'semester_installment';
                });
                if (! $hasInstallments) {
                    return $group;
                }

                return $group->reject(function (FeeCharge $c): bool {
                    $source = (string) $c->source;

                    return in_array($source, ['monthly_tuition', 'semester_fee'], true);
                });
            })
            ->values();
    }

    private function receiptChargeDisplayTitle(FeeCharge $charge): string
    {
        $short = FeeChargeLabel::tuitionInstallmentShortLabel($charge);
        if ($short !== null) {
            return $short;
        }

        return $this->presentChargeTitle((string) $charge->title);
    }

    /**
     * @param  Collection<int, FeeCharge>  $dueCharges
     * @return list<array{label: string, class_line: string, is_previous_semester: bool, charges: Collection<int, FeeCharge>}>
     */
    private function buildDueChargeSections(Student $student, Collection $dueCharges): array
    {
        if ($dueCharges->isEmpty()) {
            return [];
        }

        $student->load([
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with(['batch.academicLevel', 'batch.academicYear']),
        ]);

        $chargesByEnrollment = $dueCharges->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0);
        $seenEnrollmentIds = [];
        $sections = [];

        foreach ($student->enrollments as $enrollment) {
            $charges = $chargesByEnrollment->get($enrollment->id, collect());
            if ($charges->isEmpty()) {
                continue;
            }
            $seenEnrollmentIds[(int) $enrollment->id] = true;
            $sections[] = [
                'label' => $this->receiptSectionLabelForEnrollment($enrollment),
                'class_line' => $this->receiptClassLineForEnrollment($enrollment),
                'is_previous_semester' => (string) $enrollment->status === 'transferred',
                'is_advance_semester' => (string) $enrollment->status === StudentAdvanceEnrollmentService::STATUS_ADVANCE,
                'charges' => $charges->sortBy([['due_on', 'asc'], ['id', 'asc']])->values(),
            ];
        }

        $missingEnrollmentIds = $chargesByEnrollment->keys()
            ->map(fn ($enrollmentId): int => (int) $enrollmentId)
            ->filter(fn (int $enrollmentId): bool => $enrollmentId > 0 && ! isset($seenEnrollmentIds[$enrollmentId]))
            ->values()
            ->all();

        $orphanEnrollments = $missingEnrollmentIds === []
            ? collect()
            : StudentBatchEnrollment::query()
                ->whereIn('id', $missingEnrollmentIds)
                ->with(['batch.academicLevel', 'batch.academicYear'])
                ->get()
                ->keyBy('id');

        foreach ($chargesByEnrollment as $enrollmentId => $charges) {
            $enrollmentId = (int) $enrollmentId;
            if ($enrollmentId === 0 || isset($seenEnrollmentIds[$enrollmentId])) {
                continue;
            }

            $enrollment = $orphanEnrollments->get($enrollmentId);

            $sections[] = [
                'label' => $enrollment !== null
                    ? $this->receiptSectionLabelForEnrollment($enrollment)
                    : 'Semester #'.$enrollmentId,
                'class_line' => $enrollment !== null ? $this->receiptClassLineForEnrollment($enrollment) : '',
                'is_previous_semester' => $enrollment !== null && (string) $enrollment->status === 'transferred',
                'is_advance_semester' => $enrollment !== null
                    && (string) $enrollment->status === StudentAdvanceEnrollmentService::STATUS_ADVANCE,
                'charges' => $charges->sortBy([['due_on', 'asc'], ['id', 'asc']])->values(),
            ];
        }

        $orphanCharges = $chargesByEnrollment->get(0, collect());
        if ($orphanCharges->isNotEmpty()) {
            $sections[] = [
                'label' => 'Other fee lines',
                'class_line' => 'Not linked to a semester enrollment',
                'is_previous_semester' => false,
                'is_advance_semester' => false,
                'charges' => $orphanCharges->sortBy([['due_on', 'asc'], ['id', 'asc']])->values(),
            ];
        }

        // Current semester first, then advance / next semester, then previous / other.
        usort($sections, static function (array $a, array $b): int {
            $rank = static function (array $section): int {
                if (! empty($section['is_advance_semester'])) {
                    return 1;
                }
                if (! empty($section['is_previous_semester'])) {
                    return 2;
                }
                if (($section['label'] ?? '') === 'Other fee lines') {
                    return 3;
                }

                return 0;
            };

            return $rank($a) <=> $rank($b);
        });

        return $sections;
    }

    private function receiptSectionLabelForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        $batch = $enrollment->batch;
        if ($batch === null) {
            return 'Semester #'.$enrollment->id;
        }

        return $batch->displayLabel();
    }

    private function receiptClassLineForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        return $enrollment->batch?->displayLabel() ?? '—';
    }

    private function presentChargeTitle(string $title): string
    {
        return FeeChargeLabel::displayTitle($title);
    }

    public function receiptsHistory(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $receiptNo = trim((string) $request->string('receipt_no'));
        $payments = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->when($receiptNo !== '', fn ($q) => $q->where('receipt_no', 'like', '%'.$receiptNo.'%'))
            ->with([
                'student.currentEnrollment.batch.academicYear',
                'student.currentEnrollment.batch.academicLevel',
                'enrollment.batch.academicYear',
                'enrollment.batch.academicLevel',
            ])
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('lms.fees.receipts-history', [
            'payments' => $payments,
            'receiptNo' => $receiptNo,
        ]);
    }

    public function receiptShow(FeePayment $payment): View
    {
        $this->assertPaymentInDefaultInstitute($payment);
        $payment->load([
            'student.currentEnrollment',
            'enrollment.batch.academicLevel',
            'enrollment.batch.academicYear',
            'allocations.charge.fund',
            'allocations.charge.batch.academicLevel',
            'allocations.charge.enrollment.batch.academicLevel',
        ]);
        $institute = $this->defaultInstitute();

        return view('lms.fees.receipt-show', [
            'payment' => $payment,
            'receipt' => FeeReceiptPrint::forPayment($payment),
            'receiptIssuerName' => $this->receiptIssuerNameFor($payment),
            'receiptPendingTotal' => $this->studentOpenChargesPendingTotal((int) $institute->id, (int) $payment->student_id),
            'receiptInstituteName' => trim((string) ($institute->brand_display_name ?? config('app.name'))),
        ]);
    }

    public function receiptPrint(FeePayment $payment): View
    {
        $this->assertPaymentInDefaultInstitute($payment);
        $payment->load([
            'student.currentEnrollment',
            'enrollment.batch.academicLevel',
            'enrollment.batch.academicYear',
            'allocations.charge.fund',
            'allocations.charge.batch.academicLevel',
            'allocations.charge.enrollment.batch.academicLevel',
        ]);

        return view('lms.fees.receipt-print', [
            'payment' => $payment,
            'receipt' => FeeReceiptPrint::forPayment($payment),
        ]);
    }

    public function receiptAddFineStore(Request $request, FeePayment $payment): RedirectResponse
    {
        $this->assertPaymentInDefaultInstitute($payment);

        $data = $request->validate([
            'fine_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $fineAmount = $this->parseFineAmountRupees($request->input('fine_amount'), required: true);

        DB::transaction(function () use ($payment, $data, $fineAmount): void {
            $payment = FeePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages([
                    'fine_amount' => 'Cannot add a fine to a voided receipt.',
                ]);
            }

            $student = Student::query()
                ->where('institute_id', $payment->institute_id)
                ->lockForUpdate()
                ->findOrFail($payment->student_id);

            $enrollment = $this->enrollmentForReceipt($payment);
            $paidOn = $payment->paid_on?->toDateString() ?? now()->toDateString();

            $fineCharge = $this->createReceiptFineCharge(
                (int) $payment->institute_id,
                $student,
                $enrollment,
                [
                    'paid_on' => $paidOn,
                    'fine_reason' => $data['fine_reason'] ?? '',
                ],
                $fineAmount,
            );

            if ($payment->paid_on !== null) {
                $this->ledger->syncChargeDueDate($fineCharge, $payment->paid_on);
            }

            FeePaymentAllocation::query()->create([
                'payment_id' => $payment->id,
                'charge_id' => $fineCharge->id,
                'amount' => $fineAmount,
            ]);

            $fineCharge->update([
                'paid_amount' => $fineAmount,
                'status' => 'paid',
            ]);

            $payment->update([
                'amount' => round((float) $payment->amount + $fineAmount, 2),
            ]);

            $reason = trim((string) ($data['fine_reason'] ?? ''));
            $this->ledger->postPaymentAdjustment(
                $payment,
                $fineAmount,
                $reason !== '' ? 'Fine: '.$reason : 'Fine added to receipt',
            );
        });

        $payment->refresh();

        return redirect()
            ->route('fees.receipts.show', $payment)
            ->with('status', 'Fine added to receipt '.$payment->receipt_no.'.')
            ->with('open_receipt_print_url', route('fees.receipts.print', $payment));
    }

    public function receiptRemoveFineStore(FeePayment $payment, FeePaymentAllocation $allocation): RedirectResponse
    {
        $this->assertPaymentInDefaultInstitute($payment);
        abort_unless((int) $allocation->payment_id === (int) $payment->id, 404);

        DB::transaction(function () use ($payment, $allocation): void {
            $payment = FeePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages([
                    'fine' => 'Cannot remove a fine from a voided receipt.',
                ]);
            }

            $alloc = FeePaymentAllocation::query()
                ->where('payment_id', $payment->id)
                ->whereKey($allocation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $charge = FeeCharge::query()->lockForUpdate()->findOrFail($alloc->charge_id);

            if ((string) $charge->source !== 'fine') {
                throw ValidationException::withMessages([
                    'fine' => 'Only fine lines can be removed from a receipt.',
                ]);
            }

            $otherActiveAllocations = FeePaymentAllocation::query()
                ->where('charge_id', $charge->id)
                ->whereKeyNot($alloc->id)
                ->whereHas('payment', fn ($q) => $q->whereNull('voided_at'))
                ->exists();

            if ($otherActiveAllocations) {
                throw ValidationException::withMessages([
                    'fine' => 'This fine is linked to another receipt and cannot be removed here.',
                ]);
            }

            $fineAmount = round((float) $alloc->amount, 2);
            $alloc->delete();

            $this->ledger->postChargeVoid($charge, 'Fine removed from receipt '.$payment->receipt_no);
            $charge->delete();

            $payment->update([
                'amount' => max(0.0, round((float) $payment->amount - $fineAmount, 2)),
            ]);

            $this->ledger->postPaymentAdjustment(
                $payment,
                -$fineAmount,
                'Fine removed from receipt',
            );
        });

        $payment->refresh();

        return redirect()
            ->route('fees.receipts.show', $payment)
            ->with('status', 'Fine removed from receipt '.$payment->receipt_no.'.');
    }

    private function receiptIssuerNameFor(FeePayment $payment): ?string
    {
        $userId = FeeLedgerEntry::query()
            ->where('reference_type', 'fee_payment')
            ->where('reference_id', $payment->id)
            ->where('entry_type', 'payment')
            ->value('created_by_user_id');

        if ($userId) {
            $name = User::query()->whereKey($userId)->value('name');

            return filled($name) ? (string) $name : null;
        }

        return auth()->user()?->name;
    }

    public function receiptsStore(Request $request): RedirectResponse|JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'method' => ['nullable', 'string', 'max:32', Rule::in(['cash', 'bank transfer'])],
            'paid_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'pay' => ['nullable', 'array'],
            'pay.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'gbp_rate_pkr' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'fine_reason' => ['nullable', 'string', 'max:255'],
            /** @deprecated Single amount field; used only when no per-line pay[] values are posted. */
            'amount' => ['nullable', 'numeric', 'min:0'],
            'after_store' => ['nullable', 'string', Rule::in(['receipts', 'students'])],
        ]);

        $student = Student::query()->where('institute_id', $instituteId)->findOrFail($data['student_id']);
        $enrollment = $student->currentEnrollment;
        $fineAmount = $this->parseFineAmountRupees($request->input('fine_amount'));

        $payLines = collect($data['pay'] ?? [])
            ->mapWithKeys(fn ($v, $k): array => [(int) $k => MoneyAmount::wholeRupees($v)])
            ->filter(fn (int $v): bool => $v > 0);

        if ($payLines->isEmpty() && $fineAmount < 1) {
            $legacy = isset($data['amount']) ? (float) $data['amount'] : 0.0;
            if ($legacy >= 0.01) {
                $hasGbpDue = FeeCharge::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ['open', 'partial'])
                    ->with('fund')
                    ->get()
                    ->contains(fn (FeeCharge $charge): bool => GbpFeeCharge::matches($charge));
                if ($hasGbpDue) {
                    throw ValidationException::withMessages([
                        'pay' => 'Enter the amount on each fee line and the pounds rate in PKR.',
                    ]);
                }

                return $this->receiptsStoreLegacyAutoAllocate($request, $instituteId, $student, $enrollment, $data, $legacy, $fineAmount);
            }

            return back()
                ->withErrors(['pay' => 'Enter how much to apply on at least one fee line, add a fine, or use a total amount.'])
                ->withInput();
        }

        $chargeIds = $payLines->keys()->all();
        $chargesPreview = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('id', $chargeIds)
            ->whereIn('status', ['open', 'partial'])
            ->with('fund')
            ->get()
            ->keyBy('id');

        $gbpPaid = 0;
        $pkrPaid = 0;
        foreach ($payLines as $chargeId => $wantPay) {
            $charge = $chargesPreview->get($chargeId);
            if ($charge === null) {
                throw ValidationException::withMessages([
                    'pay.'.$chargeId => 'Invalid or closed fee line.',
                ]);
            }
            $pending = MoneyAmount::wholeRupees((float) $charge->amount - (float) $charge->paid_amount);
            if ($wantPay > $pending) {
                throw ValidationException::withMessages([
                    'pay.'.$chargeId => 'Cannot pay more than outstanding ('.GbpFeeCharge::formatChargeAmount($charge, $pending, GbpFeeCharge::parseRate($data['gbp_rate_pkr'] ?? null)).') on this line.',
                ]);
            }
            if (GbpFeeCharge::matches($charge)) {
                $gbpPaid += $wantPay;
            } else {
                $pkrPaid += $wantPay;
            }
        }

        $gbpRate = GbpFeeCharge::parseRate($data['gbp_rate_pkr'] ?? null);
        if ($gbpRate === null) {
            throw ValidationException::withMessages([
                'gbp_rate_pkr' => 'Enter the pounds rate in PKR so every fee can be shown in GBP and PKR.',
            ]);
        }

        $gbpPkrAmount = $gbpPaid > 0 && $gbpRate !== null
            ? GbpFeeCharge::pkrFromGbp($gbpPaid, $gbpRate)
            : 0;
        $total = MoneyAmount::wholeRupees($pkrPaid + $gbpPkrAmount + $fineAmount);

        if ($total < 1) {
            throw ValidationException::withMessages([
                'pay' => 'Total payment must be greater than zero.',
            ]);
        }

        $createdPayment = null;
        DB::transaction(function () use ($data, $instituteId, $student, $enrollment, $payLines, $fineAmount, $gbpRate, &$createdPayment): void {
            if ($fineAmount >= 0.01) {
                $fineCharge = $this->createReceiptFineCharge($instituteId, $student, $enrollment, $data, $fineAmount);
                $payLines->put($fineCharge->id, $fineAmount);
            }

            $chargeIds = $payLines->keys()->all();
            $charges = FeeCharge::query()
                ->where('student_id', $student->id)
                ->whereIn('id', $chargeIds)
                ->whereIn('status', ['open', 'partial'])
                ->with('fund')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $gbpPaid = 0;
            $pkrPaid = 0;
            foreach ($payLines as $chargeId => $wantPay) {
                /** @var FeeCharge|null $charge */
                $charge = $charges->get($chargeId);
                if ($charge === null) {
                    throw ValidationException::withMessages([
                        'pay.'.$chargeId => 'This fee line is no longer open.',
                    ]);
                }
                if (GbpFeeCharge::matches($charge)) {
                    $gbpPaid += $wantPay;
                } else {
                    $pkrPaid += $wantPay;
                }
            }

            if ($gbpRate === null) {
                throw ValidationException::withMessages([
                    'gbp_rate_pkr' => 'Enter the pounds rate in PKR so every fee can be shown in GBP and PKR.',
                ]);
            }

            $gbpPkrAmount = $gbpPaid > 0 && $gbpRate !== null
                ? GbpFeeCharge::pkrFromGbp($gbpPaid, $gbpRate)
                : 0;
            $total = MoneyAmount::wholeRupees($pkrPaid + $gbpPkrAmount);

            $payment = FeePayment::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment?->id,
                'receipt_no' => $this->nextReceiptNo($instituteId),
                'paid_on' => $data['paid_on'],
                'amount' => $total,
                'gbp_amount' => $gbpPaid > 0 ? $gbpPaid : null,
                'gbp_rate_pkr' => $gbpRate,
                'gbp_pkr_amount' => $gbpPaid > 0 ? $gbpPkrAmount : null,
                'method' => $data['method'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($payLines as $chargeId => $wantPay) {
                /** @var FeeCharge $charge */
                $charge = $charges->get($chargeId);
                if ($charge === null) {
                    throw ValidationException::withMessages([
                        'pay.'.$chargeId => 'This fee line is no longer open.',
                    ]);
                }
                $pending = MoneyAmount::wholeRupees((float) $charge->amount - (float) $charge->paid_amount);
                if ($wantPay > $pending) {
                    throw ValidationException::withMessages([
                        'pay.'.$chargeId => 'Outstanding changed; refresh and try again.',
                    ]);
                }
                FeePaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'charge_id' => $charge->id,
                    'amount' => $wantPay,
                ]);
                $newPaid = MoneyAmount::wholeRupees((float) $charge->paid_amount) + $wantPay;
                $charge->update([
                    'paid_amount' => (float) MoneyAmount::centsToDecimal($newPaid * 100),
                    'status' => $newPaid >= MoneyAmount::wholeRupees((float) $charge->amount) ? 'paid' : 'partial',
                ]);
            }

            $this->ledger->postPayment($payment);
            $this->ledger->postGbpConversion($payment);
            $createdPayment = $payment;
        });

        return $this->receiptStoreResponse($request, $createdPayment, $student, $data);
    }

    /**
     * Previous behaviour: one total amount, auto-spread across open charges in due order.
     */
    private function receiptsStoreLegacyAutoAllocate(
        Request $request,
        int $instituteId,
        Student $student,
        ?StudentBatchEnrollment $enrollment,
        array $data,
        float $amount,
        float $fineAmount = 0.0,
    ): RedirectResponse|JsonResponse {
        $createdPayment = null;
        DB::transaction(function () use ($data, $instituteId, $student, $enrollment, $amount, $fineAmount, &$createdPayment): void {
            $paymentAmount = $amount;
            $fineCharge = null;
            if ($fineAmount >= 0.01) {
                $fineCharge = $this->createReceiptFineCharge($instituteId, $student, $enrollment, $data, $fineAmount);
                $paymentAmount = round($paymentAmount + $fineAmount, 2);
            }

            $payment = FeePayment::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment?->id,
                'receipt_no' => $this->nextReceiptNo($instituteId),
                'paid_on' => $data['paid_on'],
                'amount' => $paymentAmount,
                'gbp_rate_pkr' => GbpFeeCharge::parseRate($data['gbp_rate_pkr'] ?? null),
                'method' => $data['method'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($fineCharge !== null) {
                FeePaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'charge_id' => $fineCharge->id,
                    'amount' => $fineAmount,
                ]);
                $fineCharge->update([
                    'paid_amount' => $fineAmount,
                    'status' => 'paid',
                ]);
            }

            $remaining = $amount;
            $openCharges = FeeCharge::query()
                ->where('student_id', $student->id)
                ->whereIn('status', ['open', 'partial'])
                ->orderBy('due_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($openCharges as $charge) {
                if ($remaining <= 0) {
                    break;
                }
                $pending = (float) $charge->amount - (float) $charge->paid_amount;
                if ($pending <= 0) {
                    continue;
                }
                $allocate = min($pending, $remaining);
                FeePaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'charge_id' => $charge->id,
                    'amount' => $allocate,
                ]);
                $newPaid = (float) $charge->paid_amount + $allocate;
                $charge->update([
                    'paid_amount' => $newPaid,
                    'status' => $newPaid >= (float) $charge->amount ? 'paid' : 'partial',
                ]);
                $remaining -= $allocate;
            }

            $this->ledger->postPayment($payment);
            $createdPayment = $payment;
        });

        return $this->receiptStoreResponse($request, $createdPayment, $student, $data);
    }

    private function createReceiptFineCharge(
        int $instituteId,
        Student $student,
        ?StudentBatchEnrollment $enrollment,
        array $data,
        float $amount,
    ): FeeCharge {
        $reason = trim((string) ($data['fine_reason'] ?? ''));
        $title = $reason !== '' ? 'Fine — '.$reason : 'Fine';
        $meta = $reason !== '' ? ['reason' => $reason] : null;

        $charge = FeeCharge::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment?->id,
            'batch_id' => $enrollment?->batch_id,
            'fee_fund_id' => null,
            'source' => 'fine',
            'title' => $title,
            'due_on' => $data['paid_on'],
            'amount' => $amount,
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => $meta,
        ]);
        $this->ledger->postCharge($charge);

        return $charge;
    }

    private function parseFineAmountRupees(mixed $raw, bool $required = false): float
    {
        $empty = $raw === null || $raw === '';
        if ($empty) {
            if ($required) {
                throw ValidationException::withMessages([
                    'fine_amount' => 'Enter a fine amount.',
                ]);
            }

            return 0.0;
        }

        $cents = MoneyAmount::parseToCents($raw);
        if ($cents === null || $cents < 100) {
            throw ValidationException::withMessages([
                'fine_amount' => 'Enter a valid whole rupee amount (minimum 1).',
            ]);
        }
        if ($cents > 9_999_999_999) {
            throw ValidationException::withMessages([
                'fine_amount' => 'Fine amount is too large.',
            ]);
        }

        return (float) MoneyAmount::centsToDecimal($cents);
    }

    private function receiptStoreResponse(
        Request $request,
        FeePayment $payment,
        Student $student,
        array $data,
    ): RedirectResponse|JsonResponse {
        $afterStore = $data['after_store'] ?? 'receipts';
        $message = 'Payment saved and receipt generated successfully.';
        $printUrl = route('fees.receipts.print', $payment);

        $redirectUrl = $afterStore === 'students'
            ? route('students.index')
            : route('fees.receipts', [
                'student_id' => $student->id,
                'receipt_paid_on' => $data['paid_on'],
            ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'print_url' => $printUrl,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()
            ->to($redirectUrl)
            ->with('status', $message)
            ->with('open_receipt_print_url', $printUrl);
    }

    private function nextReceiptNo(int $instituteId): string
    {
        $max = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->pluck('receipt_no')
            ->map(fn ($r) => trim((string) $r))
            ->filter(fn ($r) => $r !== '' && ctype_digit($r))
            ->map(fn ($r) => (int) $r)
            ->max() ?? 0;

        $next = $max + 1;

        if ($next > 99_999) {
            throw new \RuntimeException('Receipt number sequence exceeded (max 99999).');
        }

        for ($i = 0; $i < 200; $i++) {
            $n = $next + $i;
            if ($n > 99_999) {
                break;
            }
            $candidate = $this->formatSequentialReceiptNo($n);
            $exists = FeePayment::query()
                ->where('institute_id', $instituteId)
                ->where('receipt_no', $candidate)
                ->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to allocate a unique receipt number.');
    }

    private function formatSequentialReceiptNo(int $n): string
    {
        $s = (string) $n;

        return strlen($s) < 4 ? str_pad($s, 4, '0', STR_PAD_LEFT) : $s;
    }

    public function voidReceipt(Request $request): View
    {
        return view('lms.fees.void-receipt');
    }

    public function voidReceiptLookup(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $q = preg_replace('/\D+/', '', trim((string) $request->query('q', '')));

        if ($q === '') {
            return response()->json(['receipts' => []]);
        }

        $likePrefix = addcslashes($q, '%_\\').'%';
        $padded = $this->formatSequentialReceiptNo((int) $q);

        $payments = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->with('student:id,institute_id,full_name,admission_no')
            ->where(function ($w) use ($q, $likePrefix, $padded): void {
                $w->where('receipt_no', $q)
                    ->orWhere('receipt_no', $padded)
                    ->orWhere('receipt_no', 'like', $likePrefix);
            })
            ->orderByRaw('CASE WHEN receipt_no = ? OR receipt_no = ? THEN 0 ELSE 1 END', [$q, $padded])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'receipts' => $payments->map(fn (FeePayment $payment): array => [
                'id' => $payment->id,
                'receipt_no' => $payment->receipt_no,
                'student_name' => $payment->student?->full_name ?? '—',
                'admission_no' => $payment->student?->admission_no,
                'paid_on' => LmsDate::format($payment->paid_on),
                'amount' => MoneyAmount::formatMoneyDisplay($payment->amount),
                'voided' => $payment->voided_at !== null,
                'void_reason' => $payment->void_reason,
            ])->values(),
        ]);
    }

    public function voidReceiptStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:fee_payments,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data): void {
            $payment = FeePayment::query()->with('allocations')->lockForUpdate()->findOrFail($data['payment_id']);
            if ($payment->voided_at !== null) {
                return;
            }
            foreach ($payment->allocations as $alloc) {
                $charge = FeeCharge::query()->lockForUpdate()->findOrFail($alloc->charge_id);
                $newPaid = max(0, (float) $charge->paid_amount - (float) $alloc->amount);
                $charge->update([
                    'paid_amount' => $newPaid,
                    'status' => $newPaid <= 0 ? 'open' : ($newPaid >= (float) $charge->amount ? 'paid' : 'partial'),
                ]);
            }
            $payment->update([
                'voided_at' => now(),
                'void_reason' => filled($data['reason'] ?? null) ? $data['reason'] : null,
            ]);
            $this->ledger->postPaymentVoid($payment);
            $this->ledger->postGbpConversionVoid($payment);
        });

        return back()->with('status', 'Receipt voided and allocations rolled back.');
    }

    public function voidDiscount(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $q = trim((string) $request->query('q', ''));

        $discountEntries = FeeLedgerEntry::query()
            ->where('institute_id', $instituteId)
            ->whereIn('entry_type', ['discount_adjustment', 'discount_revision'])
            ->with('student:id,institute_id,full_name,admission_no')
            ->when($q !== '', fn ($query) => $query->whereIn(
                'student_id',
                StudentSearch::matchingStudentIdsQuery($instituteId, $q, ['institute_id' => $instituteId]),
            ))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('lms.fees.void-discount', [
            'discountEntries' => $discountEntries,
            'searchQ' => $q,
        ]);
    }

    public function voidDiscountStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'ledger_entry_id' => ['required', 'integer', 'exists:fee_ledger_entries,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null;

        DB::transaction(function () use ($data, $instituteId, $reason): void {
            $entry = FeeLedgerEntry::query()
                ->where('institute_id', $instituteId)
                ->whereIn('entry_type', ['discount_adjustment', 'discount_revision'])
                ->lockForUpdate()
                ->findOrFail((int) $data['ledger_entry_id']);

            $meta = is_array($entry->meta) ? $entry->meta : [];
            if (! empty($meta['voided_at'])) {
                throw ValidationException::withMessages([
                    'ledger_entry_id' => 'This discount has already been voided.',
                ]);
            }

            $changedCharges = $meta['changed_charges'] ?? [];
            if (! is_array($changedCharges) || $changedCharges === []) {
                throw ValidationException::withMessages([
                    'ledger_entry_id' => 'Discount record is missing charge details and cannot be voided.',
                ]);
            }

            $isRevision = $entry->entry_type === 'discount_revision';

            $student = Student::query()
                ->where('institute_id', $instituteId)
                ->lockForUpdate()
                ->findOrFail((int) $entry->student_id);

            $restoredTotal = 0.0;
            foreach ($changedCharges as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $chargeId = (int) ($row['charge_id'] ?? 0);
                if ($chargeId <= 0) {
                    continue;
                }

                $charge = FeeCharge::query()
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->find($chargeId);
                if (! $charge) {
                    throw ValidationException::withMessages([
                        'ledger_entry_id' => 'A tuition charge linked to this discount no longer exists.',
                    ]);
                }

                $before = round((float) ($row['before'] ?? 0), 2);
                $after = round((float) ($row['after'] ?? 0), 2);
                $current = round((float) $charge->amount, 2);
                if (abs($current - $after) > 0.02) {
                    throw ValidationException::withMessages([
                        'ledger_entry_id' => 'Tuition charges changed since this discount was applied. Void manually after review.',
                    ]);
                }

                $paid = (float) $charge->paid_amount;
                if ($paid > $before + 0.0001) {
                    throw ValidationException::withMessages([
                        'ledger_entry_id' => 'Cannot void discount: payments exceed the restored tuition amount on one or more installments.',
                    ]);
                }

                $newStatus = $paid >= $before ? 'paid' : ($paid > 0 ? 'partial' : 'open');
                $chargeMeta = is_array($charge->meta) ? $charge->meta : [];
                $revisionKey = $isRevision ? 'discount_revisions' : 'discount_updates';
                if (isset($chargeMeta[$revisionKey]) && is_array($chargeMeta[$revisionKey])) {
                    foreach ($chargeMeta[$revisionKey] as $idx => $update) {
                        if (! is_array($update)) {
                            continue;
                        }
                        if (round((float) ($update['amount_after'] ?? 0), 2) === $after
                            && round((float) ($update['amount_before'] ?? 0), 2) === $before) {
                            $chargeMeta[$revisionKey][$idx]['voided_at'] = now()->toIso8601String();
                            $chargeMeta[$revisionKey][$idx]['void_reason'] = $reason;
                            $chargeMeta[$revisionKey][$idx]['voided_by_user_id'] = auth()->id();
                            break;
                        }
                    }
                }

                if ($isRevision) {
                    if (isset($meta['gross_cents'])) {
                        $chargeMeta['semester_fee_gross_cents'] = (int) $meta['gross_cents'];
                    }
                    if (isset($meta['old_discount_cents'])) {
                        $chargeMeta['semester_fee_discount_cents'] = (int) $meta['old_discount_cents'];
                    }
                    if (isset($meta['old_final_cents'])) {
                        $chargeMeta['semester_fee_final_cents'] = (int) $meta['old_final_cents'];
                    }
                }

                $charge->update([
                    'amount' => $before,
                    'status' => $newStatus,
                    'meta' => $chargeMeta,
                ]);
                $restoredTotal += max(0.0, $before - $after);
            }

            $meta['voided_at'] = now()->toIso8601String();
            $meta['void_reason'] = $reason;
            $meta['voided_by_user_id'] = auth()->id();
            $entry->update(['meta' => $meta]);

            $appliedAmount = (float) ($meta['applied_amount'] ?? 0);
            if ($isRevision && $appliedAmount <= 0) {
                $newDiscountCents = (int) ($meta['new_discount_cents'] ?? 0);
                $appliedAmount = $newDiscountCents > 0
                    ? (float) MoneyAmount::centsToDecimal($newDiscountCents)
                    : 0.0;
            }

            FeeLedgerEntry::query()->create([
                'institute_id' => $instituteId,
                'student_id' => (int) $student->id,
                'enrollment_id' => $entry->enrollment_id,
                'occurred_at' => now(),
                'entry_type' => 'discount_void',
                'description' => $isRevision ? 'Semester discount revision voided' : 'Tuition discount voided',
                'debit' => 0,
                'credit' => 0,
                'reference_type' => 'fee_ledger_entry',
                'reference_id' => $entry->id,
                'meta' => [
                    'reason' => $reason,
                    'reversed_entry_id' => $entry->id,
                    'reversed_entry_type' => $entry->entry_type,
                    'restored_amount' => round($restoredTotal, 2),
                    'applied_amount' => $appliedAmount,
                    'batch_id' => (int) ($meta['batch_id'] ?? 0),
                ],
                'created_by_user_id' => auth()->id(),
            ]);
        });

        return back()->with('status', 'Discount voided and tuition amounts restored.');
    }

    public function packages(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        return view('lms.fees.packages', [
            'packages' => FeePackage::query()->where('institute_id', $instituteId)->with('batch')->orderByDesc('id')->get(),
            'batches' => Batch::forDropdown($instituteId),
            'students' => Student::query()->where('institute_id', $instituteId)->orderByRollNo()->get(),
        ]);
    }

    public function packagesStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'tuition_amount' => ['required', 'numeric', 'min:0'],
        ]);
        FeePackage::query()->create([
            'institute_id' => $instituteId,
            'name' => $data['name'],
            'batch_id' => $data['batch_id'] ?? null,
            'tuition_amount' => $data['tuition_amount'],
            'is_active' => true,
        ]);

        return back()->with('status', 'Fee package created.');
    }

    public function updateFee(): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicYear', 'academicLevel'])
            ->orderForPicker()
            ->get();

        $oldBatchId = (int) old('batch_id', 0);
        $oldBatchIds = collect(old('batch_ids', []))
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();
        if ($oldBatchId > 0 && $oldBatchIds === []) {
            $oldBatchIds = [$oldBatchId];
        }

        $oldStudentId = (int) old('student_id', 0);
        $initialSearchQ = '';
        if ($oldStudentId > 0) {
            $oldStudent = Student::query()
                ->where('institute_id', $instituteId)
                ->find($oldStudentId);
            $initialSearchQ = trim((string) ($oldStudent?->full_name ?? ''));
        }

        $academicYearId = (string) old('academic_year_id', '');
        if ($academicYearId === '' && $oldBatchId > 0) {
            $oldBatch = $batches->first(static fn (Batch $b): bool => (int) $b->id === $oldBatchId);
            if ($oldBatch) {
                $academicYearId = (string) $oldBatch->academic_year_id;
            }
        }

        return view('lms.fees.update', [
            'feeUpdateInitial' => [
                'studentsUrl' => route('fees.generate.students'),
                'updatePrefillUrl' => route('fees.update.student-prefill'),
                'allBatches' => $batches->map(static fn (Batch $b): array => [
                    'id' => (int) $b->id,
                    'year_id' => (int) $b->academic_year_id,
                    'label' => $b->displayLabel(),
                ])->values()->all(),
                'batchId' => $oldBatchId > 0 ? (string) $oldBatchId : '',
                'academicYearId' => $academicYearId,
                'studentId' => $oldStudentId > 0 ? (string) $oldStudentId : '',
                'initialSearchQ' => $initialSearchQ,
                'discountMode' => (string) old('discount_mode', 'amount'),
                'discountValue' => (string) old('discount_value', ''),
            ],
        ]);
    }

    public function updateFeePrefill(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $batchId = $request->integer('batch_id');
        $studentId = $request->integer('student_id');
        if ($batchId <= 0 || $studentId <= 0) {
            return response()->json(['found' => false]);
        }

        $student = Student::query()->where('institute_id', $instituteId)->find($studentId);
        if (! $student) {
            return response()->json(['found' => false]);
        }

        $enrollment = $this->advanceEnrollments->enrollmentForFeePosting($studentId, $batchId);
        if ($enrollment === null) {
            return response()->json(['found' => false]);
        }

        $cohort = PostedSemesterTuitionSummary::cohortForStudentBatch($student, $batchId, (int) $enrollment->id);
        if ($cohort === null) {
            return response()->json(['found' => false]);
        }

        $block = $cohort['summary'];
        $displayCharges = $cohort['charges'];

        $installments = $displayCharges->map(function (FeeCharge $c): array {
            $amount = (float) $c->amount;
            $paid = (float) $c->paid_amount;
            $remaining = max(0.0, $amount - $paid);
            $meta = is_array($c->meta) ? $c->meta : [];
            $title = trim((string) ($meta['installment_label'] ?? $meta['installment'] ?? $c->title ?? 'Installment'));

            return [
                'title' => $title !== '' ? $title : 'Installment',
                'amount' => $amount,
                'amount_display' => MoneyAmount::formatMoneyDisplay($amount),
                'paid' => $paid,
                'paid_display' => MoneyAmount::formatMoneyDisplay($paid),
                'remaining' => $remaining,
                'remaining_display' => MoneyAmount::formatMoneyDisplay($remaining),
                'status' => $c->status,
                'due_on' => $c->due_on !== null ? LmsDate::format($c->due_on) : null,
            ];
        })->values()->all();

        $openPartial = $displayCharges->whereIn('status', ['open', 'partial']);
        $totalTuition = $this->grossTuitionBaseForDiscount($block, $displayCharges);
        $remainingTuition = (float) $openPartial->sum(
            fn (FeeCharge $c): float => max(0.0, (float) $c->amount - (float) $c->paid_amount)
        );
        $paidTotal = (float) $displayCharges->sum(fn (FeeCharge $c): float => (float) $c->paid_amount);

        return response()->json([
            'found' => true,
            'placement_label' => $block['placement_label'] ?? $block['class_line'] ?? '',
            'gross' => $block['gross'],
            'gross_display' => $block['gross'] !== null ? MoneyAmount::formatMoneyDisplay($block['gross']) : null,
            'discount' => $block['discount'],
            'discount_display' => $block['discount'] !== null && (float) $block['discount'] > 0
                ? MoneyAmount::formatMoneyDisplay($block['discount'])
                : null,
            'final' => $block['final'],
            'final_display' => $block['final'] !== null ? MoneyAmount::formatMoneyDisplay($block['final']) : null,
            'concession_pct' => $block['concession_pct'],
            'total_tuition' => $totalTuition,
            'total_tuition_display' => MoneyAmount::formatMoneyDisplay($totalTuition),
            'remaining_tuition' => $remainingTuition,
            'remaining_tuition_display' => MoneyAmount::formatMoneyDisplay($remainingTuition),
            'paid_total' => $paidTotal,
            'paid_total_display' => MoneyAmount::formatMoneyDisplay($paidTotal),
            'installments' => $installments,
        ]);
    }

    public function updateFeeStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'discount_mode' => ['required', 'string', 'in:amount,percentage'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $student = Student::query()->where('institute_id', $instituteId)->findOrFail((int) $data['student_id']);
        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail((int) $data['batch_id']);
        if ((int) $batch->academic_year_id !== (int) $data['academic_year_id']) {
            return back()->withErrors(['batch_id' => 'Selected semester does not belong to selected year.'])->withInput();
        }

        $enrollment = $this->advanceEnrollments->enrollmentForFeePosting((int) $student->id, (int) $batch->id)
            ?? $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $batch);

        $discountMode = (string) $data['discount_mode'];
        if ($discountMode === 'amount') {
            if (! preg_match('/^\d+$/', trim((string) $data['discount_value']))) {
                return back()->withErrors(['discount_value' => 'Amount discount must be a whole number.'])->withInput();
            }
            $discountValue = (float) (int) $data['discount_value'];
        } else {
            if (! preg_match('/^\d+(\.\d{1,2})?$/', trim((string) $data['discount_value']))) {
                return back()->withErrors(['discount_value' => 'Enter a valid percentage (up to 2 decimal places).'])->withInput();
            }
            $discountValue = round((float) $data['discount_value'], 2);
        }
        if ($discountMode === 'percentage' && $discountValue > 100) {
            return back()->withErrors(['discount_value' => 'Percentage discount cannot be greater than 100.'])->withInput();
        }

        $reason = filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null;

        $changedCharges = [];
        $discountApplied = 0.0;
        $manualPercent = 0.0;
        DB::transaction(function () use (
            $student,
            $batch,
            $enrollment,
            $discountMode,
            $discountValue,
            $reason,
            &$changedCharges,
            &$discountApplied,
            &$manualPercent
        ): void {
            $cohort = PostedSemesterTuitionSummary::cohortForStudentBatch($student, (int) $batch->id, (int) $enrollment->id);
            if ($cohort === null) {
                throw ValidationException::withMessages([
                    'student_id' => 'No posted semester tuition found in selected semester.',
                ]);
            }

            /** @var Collection<int, FeeCharge> $cohortCharges */
            $cohortCharges = $cohort['charges'];
            $totalTuition = $this->grossTuitionBaseForDiscount($cohort['summary'], $cohortCharges);
            if ($totalTuition <= 0) {
                throw ValidationException::withMessages([
                    'student_id' => 'No tuition amount found in selected semester.',
                ]);
            }

            $openChargeIds = $cohortCharges
                ->filter(fn (FeeCharge $charge): bool => in_array($charge->status, ['open', 'partial'], true))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($openChargeIds === []) {
                throw ValidationException::withMessages([
                    'student_id' => 'No open tuition installments found in selected semester.',
                ]);
            }

            $tuitionCharges = FeeCharge::query()
                ->whereIn('id', $openChargeIds)
                ->orderBy('due_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (FeeCharge $charge): bool => $this->isTuitionChargeSource((string) $charge->source))
                ->values();

            if ($tuitionCharges->isEmpty()) {
                throw ValidationException::withMessages([
                    'student_id' => 'No open tuition installments found in selected semester.',
                ]);
            }

            $remainingTuition = (float) $tuitionCharges->sum(fn (FeeCharge $c) => max(0.0, (float) $c->amount - (float) $c->paid_amount));
            if ($remainingTuition <= 0) {
                throw ValidationException::withMessages([
                    'student_id' => 'No remaining tuition amount found in selected semester.',
                ]);
            }

            $discountAmount = $discountMode === 'percentage'
                ? round(($totalTuition * $discountValue) / 100, 2)
                : $discountValue;
            if ($discountAmount <= 0) {
                throw ValidationException::withMessages([
                    'discount_value' => 'Discount must be greater than zero.',
                ]);
            }

            $discountApplied = min($discountAmount, $remainingTuition);
            $manualPercent = $discountMode === 'percentage'
                ? $discountValue
                : round(($discountApplied / $totalTuition) * 100, 2);
            $remainingDiscount = $discountApplied;
            foreach ($tuitionCharges as $charge) {
                if ($remainingDiscount <= 0.0001) {
                    break;
                }

                $amount = (float) $charge->amount;
                $paid = (float) $charge->paid_amount;
                $outstanding = max(0.0, $amount - $paid);
                if ($outstanding <= 0) {
                    continue;
                }

                $cut = min($remainingDiscount, $outstanding);
                $newAmount = round(max($paid, $amount - $cut), 2);
                $newStatus = $paid >= $newAmount ? 'paid' : ($paid > 0 ? 'partial' : 'open');
                $meta = is_array($charge->meta) ? $charge->meta : [];
                $meta['discount_updates'][] = [
                    'at' => now()->toIso8601String(),
                    'mode' => $discountMode,
                    'reason' => $reason,
                    'amount_before' => $amount,
                    'amount_after' => $newAmount,
                    'cut' => round($cut, 2),
                    'applied_percentage' => $manualPercent,
                    'by_user_id' => auth()->id(),
                ];

                $charge->update([
                    'amount' => $newAmount,
                    'status' => $newStatus,
                    'meta' => $meta,
                ]);

                $changedCharges[] = [
                    'charge_id' => $charge->id,
                    'before' => $amount,
                    'after' => $newAmount,
                    'cut' => round($cut, 2),
                ];
                $remainingDiscount = round($remainingDiscount - $cut, 2);
            }

            FeeLedgerEntry::query()->create([
                'institute_id' => (int) $student->institute_id,
                'student_id' => (int) $student->id,
                'enrollment_id' => (int) $enrollment->id,
                'occurred_at' => now(),
                'entry_type' => 'discount_adjustment',
                'description' => 'Tuition discount applied for '.$batch->displayLabel(),
                'debit' => 0,
                'credit' => 0,
                'reference_type' => 'fee_charge',
                'reference_id' => $changedCharges[0]['charge_id'] ?? null,
                'meta' => [
                    'reason' => $reason,
                    'mode' => $discountMode,
                    'applied_amount' => $discountApplied,
                    'applied_percentage' => $manualPercent,
                    'batch_id' => (int) $batch->id,
                    'changed_charges' => $changedCharges,
                ],
                'created_by_user_id' => auth()->id(),
            ]);
        });

        return back()->with(
            'status',
            'Discount applied: '.MoneyAmount::formatMoneyDisplay($discountApplied).' ('.$manualPercent.'%) on total semester tuition.'
        );
    }

    public function reviseDiscount(): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicYear', 'academicLevel'])
            ->orderForPicker()
            ->get();

        $oldBatchId = (int) old('batch_id', 0);
        $oldBatchIds = collect(old('batch_ids', []))
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();
        if ($oldBatchId > 0 && $oldBatchIds === []) {
            $oldBatchIds = [$oldBatchId];
        }

        $oldStudentId = (int) old('student_id', 0);
        $initialSearchQ = '';
        if ($oldStudentId > 0) {
            $oldStudent = Student::query()
                ->where('institute_id', $instituteId)
                ->find($oldStudentId);
            $initialSearchQ = trim((string) ($oldStudent?->full_name ?? ''));
        }

        return view('lms.fees.revise-discount', [
            'feeReviseInitial' => [
                'studentsUrl' => route('fees.generate.students'),
                'revisePrefillUrl' => route('fees.revise-discount.student-prefill'),
                'allBatches' => $batches->map(static fn (Batch $b): array => [
                    'id' => (int) $b->id,
                    'year_id' => (int) $b->academic_year_id,
                    'label' => $b->displayLabel(),
                ])->values()->all(),
                'batchIds' => $oldBatchIds,
                'studentId' => $oldStudentId > 0 ? (string) $oldStudentId : '',
                'initialSearchQ' => $initialSearchQ,
                'discountMode' => (string) old('discount_mode', 'percentage'),
                'discountValue' => (string) old('discount_value', ''),
            ],
        ]);
    }

    public function reviseDiscountPrefill(Request $request): JsonResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $studentId = $request->integer('student_id');
        $batchId = $request->integer('batch_id');
        if ($studentId <= 0) {
            return response()->json(['found' => false]);
        }

        $student = Student::query()->where('institute_id', $instituteId)->find($studentId);
        if (! $student) {
            return response()->json(['found' => false]);
        }

        if ($batchId <= 0) {
            $blocks = PostedSemesterTuitionSummary::forStudent($student);
            if ($blocks === []) {
                return response()->json(['found' => false]);
            }

            $semesters = collect($blocks)
                ->map(function (array $block) use ($student): ?array {
                    $batchId = (int) ($block['batch_id'] ?? 0);
                    if ($batchId <= 0) {
                        return null;
                    }

                    $enrollmentId = (int) ($block['enrollment_id'] ?? 0);
                    $paidTotal = 0.0;
                    $cohort = PostedSemesterTuitionSummary::cohortForStudentBatch(
                        $student,
                        $batchId,
                        $enrollmentId > 0 ? $enrollmentId : null,
                    );
                    if ($cohort !== null) {
                        $paidTotal = (float) $cohort['charges']->sum(
                            fn (FeeCharge $c): float => (float) $c->paid_amount
                        );
                    }

                    return [
                        'batch_id' => $batchId,
                        'enrollment_id' => $enrollmentId,
                        'label' => (string) ($block['placement_label'] ?? $block['class_line'] ?? 'Semester'),
                        'gross' => $block['gross'],
                        'gross_display' => $block['gross'] !== null ? MoneyAmount::formatMoneyDisplay($block['gross']) : null,
                        'discount' => $block['discount'],
                        'discount_display' => $block['discount'] !== null && (float) $block['discount'] > 0
                            ? MoneyAmount::formatMoneyDisplay($block['discount'])
                            : null,
                        'final' => $block['final'],
                        'final_display' => $block['final'] !== null ? MoneyAmount::formatMoneyDisplay($block['final']) : null,
                        'concession_pct' => $block['concession_pct'],
                        'paid_total' => $paidTotal,
                        'paid_total_display' => MoneyAmount::formatMoneyDisplay($paidTotal),
                    ];
                })
                ->filter()
                ->unique(fn (array $sem): string => (int) $sem['enrollment_id'].'-'.(int) $sem['batch_id'])
                ->values();
            if ($semesters->isEmpty()) {
                return response()->json(['found' => false]);
            }

            return response()->json([
                'found' => true,
                'semesters' => $semesters->all(),
            ]);
        }

        $enrollment = $this->advanceEnrollments->enrollmentForFeePosting($studentId, $batchId);
        if ($enrollment === null) {
            return response()->json(['found' => false]);
        }

        $cohort = PostedSemesterTuitionSummary::cohortForStudentBatch($student, $batchId, (int) $enrollment->id);
        if ($cohort === null) {
            return response()->json(['found' => false]);
        }

        $block = $cohort['summary'];
        $displayCharges = $cohort['charges'];
        $batch = Batch::query()->where('institute_id', $instituteId)->find($batchId);

        $installments = $displayCharges->map(function (FeeCharge $c): array {
            $amount = (float) $c->amount;
            $paid = (float) $c->paid_amount;
            $remaining = max(0.0, $amount - $paid);
            $meta = is_array($c->meta) ? $c->meta : [];
            $title = trim((string) ($meta['installment_label'] ?? $meta['installment'] ?? $c->title ?? 'Installment'));

            return [
                'title' => $title !== '' ? $title : 'Installment',
                'amount' => $amount,
                'amount_display' => MoneyAmount::formatMoneyDisplay($amount),
                'paid' => $paid,
                'paid_display' => MoneyAmount::formatMoneyDisplay($paid),
                'remaining' => $remaining,
                'remaining_display' => MoneyAmount::formatMoneyDisplay($remaining),
                'status' => $c->status,
                'due_on' => $c->due_on !== null ? LmsDate::format($c->due_on) : null,
            ];
        })->values()->all();

        $paidTotal = (float) $displayCharges->sum(fn (FeeCharge $c): float => (float) $c->paid_amount);

        return response()->json([
            'found' => true,
            'placement_label' => $block['placement_label'] ?? $block['class_line'] ?? '',
            'academic_year_id' => $batch?->academic_year_id,
            'gross' => $block['gross'],
            'gross_display' => $block['gross'] !== null ? MoneyAmount::formatMoneyDisplay($block['gross']) : null,
            'discount' => $block['discount'],
            'discount_display' => $block['discount'] !== null && (float) $block['discount'] > 0
                ? MoneyAmount::formatMoneyDisplay($block['discount'])
                : null,
            'final' => $block['final'],
            'final_display' => $block['final'] !== null ? MoneyAmount::formatMoneyDisplay($block['final']) : null,
            'concession_pct' => $block['concession_pct'],
            'paid_total' => $paidTotal,
            'paid_total_display' => MoneyAmount::formatMoneyDisplay($paidTotal),
            'installments' => $installments,
        ]);
    }

    public function reviseDiscountStore(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'batch_ids' => ['nullable', 'array'],
            'batch_ids.*' => ['integer', 'exists:batches,id'],
            'enrollment_ids' => ['nullable', 'array'],
            'enrollment_ids.*' => ['integer', 'exists:student_batch_enrollments,id'],
            'discount_mode' => ['required', 'string', 'in:amount,percentage'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = Student::query()->where('institute_id', $instituteId)->findOrFail((int) $data['student_id']);
        $enrollmentIdsByBatch = collect($data['enrollment_ids'] ?? [])
            ->mapWithKeys(static fn ($enrollmentId, $batchKey): array => [(int) $batchKey => (int) $enrollmentId]);
        $selectedBatchIds = collect($data['batch_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();
        if ($selectedBatchIds->isEmpty() && ! empty($data['batch_id'])) {
            $selectedBatchIds = collect([(int) $data['batch_id']]);
        }
        if ($selectedBatchIds->isEmpty()) {
            return back()->withErrors(['batch_ids' => 'Select at least one semester.'])->withInput();
        }
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->whereIn('id', $selectedBatchIds->all())
            ->get()
            ->keyBy('id');
        if ($batches->count() !== $selectedBatchIds->count()) {
            return back()->withErrors(['batch_ids' => 'One or more selected semesters are invalid.'])->withInput();
        }

        $discountMode = (string) $data['discount_mode'];
        if ($discountMode === 'amount') {
            if (! preg_match('/^\d+$/', trim((string) $data['discount_value']))) {
                return back()->withErrors(['discount_value' => 'Amount discount must be a whole number.'])->withInput();
            }
            $discountValue = (float) (int) $data['discount_value'];
        } else {
            if (! preg_match('/^\d+(\.\d{1,2})?$/', trim((string) $data['discount_value']))) {
                return back()->withErrors(['discount_value' => 'Enter a valid percentage (up to 2 decimal places).'])->withInput();
            }
            $discountValue = round((float) $data['discount_value'], 2);
        }
        if ($discountMode === 'percentage' && $discountValue > 100) {
            return back()->withErrors(['discount_value' => 'Percentage discount cannot be greater than 100.'])->withInput();
        }
        if ($discountMode === 'amount') {
            $amountCents = MoneyAmount::parseToCents(trim((string) $data['discount_value']));
            if ($amountCents === null || $amountCents <= 0) {
                return back()->withErrors(['discount_value' => 'Enter a valid discount amount.'])->withInput();
            }
        }

        $reason = filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null;

        $results = [];
        $skippedLabels = [];
        DB::transaction(function () use (
            $student,
            $selectedBatchIds,
            $batches,
            $enrollmentIdsByBatch,
            $discountMode,
            $discountValue,
            $reason,
            &$results,
            &$skippedLabels
        ): void {
            foreach ($selectedBatchIds as $batchId) {
                $batch = $batches->get((int) $batchId);
                if (! $batch instanceof Batch) {
                    continue;
                }

                $preferredEnrollmentId = (int) ($enrollmentIdsByBatch->get((int) $batchId) ?? 0);
                $enrollment = $this->advanceEnrollments->enrollmentForTuitionCohort(
                    $student,
                    (int) $batch->id,
                    $preferredEnrollmentId > 0 ? $preferredEnrollmentId : null,
                );
                if ($enrollment === null) {
                    throw ValidationException::withMessages([
                        'batch_ids' => 'No posted tuition found for '.$batch->displayLabel().'.',
                    ]);
                }

                $result = $this->reviseSemesterDiscount->revise(
                    $student,
                    $batch,
                    $enrollment,
                    $discountMode,
                    $discountValue,
                    $reason,
                    auth()->id(),
                );
                $result['batch_label'] = $batch->displayLabel();
                if (! empty($result['skipped'])) {
                    $skippedLabels[] = $batch->displayLabel();

                    continue;
                }
                $results[] = $result;
            }
        });

        if ($results === [] && $skippedLabels === []) {
            return back()->withErrors(['batch_ids' => 'No semester discount was revised.'])->withInput();
        }

        if ($results === []) {
            return back()->with(
                'status',
                'Selected semester(s) already have this discount: '.implode(', ', $skippedLabels).'.'
            );
        }

        $batchLabels = collect($results)->pluck('batch_label')->implode(', ');
        $totalOld = (float) collect($results)->sum('old_discount');
        $totalNew = (float) collect($results)->sum('new_discount');
        $totalFinal = (float) collect($results)->sum('new_final');

        $status = 'Discount revised for '.$batchLabels.': '
            .MoneyAmount::formatMoneyDisplay($totalOld).' → '
            .MoneyAmount::formatMoneyDisplay($totalNew)
            .'. Updated final tuition total: '.MoneyAmount::formatMoneyDisplay($totalFinal).'.';
        if ($skippedLabels !== []) {
            $status .= ' Already at target discount: '.implode(', ', $skippedLabels).'.';
        }

        return back()->with('status', $status);
    }

    /**
     * Full list tuition before concessions — percentage discounts apply on this base, not posted installment totals.
     *
     * @param  array<string, mixed>  $cohortSummary
     * @param  Collection<int, FeeCharge>  $charges
     */
    private function grossTuitionBaseForDiscount(array $cohortSummary, Collection $charges): float
    {
        $gross = $cohortSummary['gross'] ?? null;
        if ($gross !== null && (float) $gross > 0) {
            return (float) $gross;
        }

        return (float) $charges->sum(fn (FeeCharge $charge): float => (float) $charge->amount);
    }

    private function isTuitionChargeSource(string $source): bool
    {
        return in_array($source, ['monthly_tuition', 'semester_fee', 'semester_installment', 'admission_installment'], true)
            || str_contains($source, 'installment');
    }

    public function balanceSheet(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $today = now()->toDateString();
        $from = $request->input('from') ?: $today;
        $to = $request->input('to') ?: $today;
        $batchIds = $this->balanceSheetBatchIds($request, $instituteId);
        $hasPlacementFilter = $batchIds !== null;

        $chargesQ = FeeCharge::query()->where('institute_id', $instituteId);
        $paymentsQ = FeePayment::query()->where('institute_id', $instituteId)->whereNull('voided_at');
        $this->applyBalanceSheetBatchScope($chargesQ, $batchIds, 'charge');
        $this->applyBalanceSheetBatchScope($paymentsQ, $batchIds, 'payment');
        if ($from) {
            $chargesQ->whereDate('created_at', '>=', $from);
            $paymentsQ->whereDate('paid_on', '>=', $from);
        }
        if ($to) {
            $chargesQ->whereDate('created_at', '<=', $to);
            $paymentsQ->whereDate('paid_on', '<=', $to);
        }

        $activeStudentIds = StudentBatchEnrollment::query()
            ->where('status', 'active')
            ->whereNull('left_on')
            ->whereHas('batch', fn ($b) => $b->where('institute_id', $instituteId))
            ->when($batchIds !== null, function ($query) use ($batchIds): void {
                if ($batchIds === []) {
                    $query->whereRaw('0 = 1');
                } else {
                    $query->whereIn('batch_id', $batchIds);
                }
            })
            ->select('student_id')
            ->distinct();

        $chargesActiveQ = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->whereIn('student_id', $activeStudentIds);
        $this->applyBalanceSheetBatchScope($chargesActiveQ, $batchIds, 'charge');
        if ($from) {
            $chargesActiveQ->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $chargesActiveQ->whereDate('created_at', '<=', $to);
        }

        $outstandingQ = FeeCharge::query()->where('institute_id', $instituteId);
        $this->applyBalanceSheetBatchScope($outstandingQ, $batchIds, 'charge');

        $totals = [
            'charges' => (float) (clone $chargesQ)->sum('amount'),
            'paid' => (float) $paymentsQ->sum('amount'),
            'outstanding' => (float) $outstandingQ->sum(DB::raw('amount - paid_amount')),
            'outstanding_in_scope' => (float) (clone $chargesQ)->sum(DB::raw('amount - paid_amount')),
            'charges_active_students' => (float) $chargesActiveQ->sum('amount'),
        ];

        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
        $filterInitial = $this->balanceSheetFilterInitial($request, $this->feeGenerateBatchesPayload($batches));

        return view('lms.fees.balance-sheet', [
            'totals' => $totals,
            'from' => $from,
            'to' => $to,
            'academicYears' => AcademicYear::query()
                ->where('institute_id', $instituteId)
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->get(),
            'filterInitial' => $filterInitial,
            'hasPlacementFilter' => $hasPlacementFilter,
            'filterLabel' => $this->balanceSheetFilterLabel($request, $instituteId, $batchIds),
        ]);
    }

    public function collection(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $date = $this->sanitizeDateInput($request->input('date')) ?? now()->toDateString();

        $paymentsQuery = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->whereNull('voided_at')
            ->whereDate('paid_on', $date);

        $totalReceived = (float) (clone $paymentsQuery)->sum('amount');
        $totalTuition = (float) FeePaymentAllocation::query()
            ->whereIn('payment_id', (clone $paymentsQuery)->select('fee_payments.id'))
            ->whereHas('charge', fn ($query) => $query->semesterTuition())
            ->sum('amount');
        $totalOther = max(0.0, round($totalReceived - $totalTuition, 2));

        $payments = (clone $paymentsQuery)
            ->with(['student', 'enrollment', 'allocations.charge'])
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('lms.fees.collection', [
            'payments' => $payments,
            'date' => $date,
            'totalReceived' => $totalReceived,
            'totalTuition' => $totalTuition,
            'totalOther' => $totalOther,
        ]);
    }

    public function reports(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $studentId = $request->integer('student_id');
        $students = Student::query()->where('institute_id', $instituteId)->orderByRollNo()->get();
        $charges = collect();
        $payments = collect();
        if ($studentId) {
            $charges = FeeCharge::query()->where('student_id', $studentId)->orderByDesc('id')->get();
            $payments = FeePayment::query()->where('student_id', $studentId)->orderByDesc('id')->get();
        }

        return view('lms.fees.reports', compact('students', 'studentId', 'charges', 'payments'));
    }

    public function transactions(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        [$from, $to] = $this->resolveDateRangeFilter($request, $instituteId);
        $preset = (string) $request->input('period', '');

        $entries = DB::table('fee_ledger_entries as le')
            ->leftJoin('students as s', 's.id', '=', 'le.student_id')
            ->select('le.*', 's.full_name as student_name')
            ->where('le.institute_id', $instituteId)
            ->when($from, fn ($q) => $q->whereDate('le.occurred_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('le.occurred_at', '<=', $to))
            ->orderByDesc('le.occurred_at')
            ->orderByDesc('le.id')
            ->paginate(60)
            ->withQueryString();

        return view('lms.fees.transactions', compact('entries', 'from', 'to', 'preset'));
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveDateRangeFilter(Request $request, int $instituteId): array
    {
        $today = Carbon::today();
        $preset = (string) $request->input('period', '');

        if ($preset === 'today') {
            return [$today->toDateString(), $today->toDateString()];
        }
        if ($preset === 'yesterday') {
            $yesterday = $today->copy()->subDay();

            return [$yesterday->toDateString(), $yesterday->toDateString()];
        }
        if ($preset === 'last_7_days') {
            return [$today->copy()->subDays(6)->toDateString(), $today->toDateString()];
        }
        if ($preset === 'this_month') {
            return [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()];
        }
        if ($preset === 'last_15_days') {
            return [$today->copy()->subDays(14)->toDateString(), $today->toDateString()];
        }
        if ($preset === 'last_month') {
            $lastMonth = $today->copy()->subMonthNoOverflow();

            return [$lastMonth->copy()->startOfMonth()->toDateString(), $lastMonth->copy()->endOfMonth()->toDateString()];
        }
        if ($preset === 'semester') {
            $year = AcademicYear::query()
                ->where('institute_id', $instituteId)
                ->where('is_current', true)
                ->first();
            if ($year !== null && $year->starts_on && $year->ends_on) {
                return [$year->starts_on->toDateString(), $year->ends_on->toDateString()];
            }
        }

        $safeFrom = $this->sanitizeDateInput($request->input('from'));
        $safeTo = $this->sanitizeDateInput($request->input('to'));

        if ($safeFrom !== null && $safeTo !== null) {
            $rangeFrom = $safeFrom <= $safeTo ? $safeFrom : $safeTo;
            $rangeTo = $safeFrom <= $safeTo ? $safeTo : $safeFrom;

            return [$rangeFrom, $rangeTo];
        }

        if ($safeFrom !== null) {
            return [$safeFrom, $safeFrom];
        }

        if ($safeTo !== null) {
            return [$safeTo, $safeTo];
        }

        return [null, null];
    }

    private function sanitizeDateInput(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Sum of outstanding (amount − paid_amount) on all open/partial fee lines for the student.
     */
    private function studentOpenChargesPendingTotal(int $instituteId, int $studentId): float
    {
        return $this->studentFeePicker->outstandingTotal($instituteId, $studentId);
    }

    private function assertPaymentInDefaultInstitute(FeePayment $payment): void
    {
        abort_unless(
            (int) $payment->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }

    private function enrollmentForReceipt(FeePayment $payment): ?StudentBatchEnrollment
    {
        if ($payment->enrollment_id) {
            return $payment->enrollment
                ?? StudentBatchEnrollment::query()->find($payment->enrollment_id);
        }

        $payment->loadMissing('allocations.charge');
        foreach ($payment->allocations as $alloc) {
            $enrollmentId = $alloc->charge?->enrollment_id;
            if ($enrollmentId) {
                return StudentBatchEnrollment::query()->find($enrollmentId);
            }
        }

        return $payment->student?->currentEnrollment;
    }

    /**
     * @param  Collection<int, Batch>  $batches
     * @return array<int, array<string, mixed>>
     */
    private function feeGenerateBatchesPayload(Collection $batches): array
    {
        return $batches->map(static function (Batch $b): array {
            $b->loadMissing(['academicLevel', 'academicYear']);
            $semesterLabel = $b->semesterPickerLabel();
            $termRaw = (string) ($b->semester_term ?? '');

            return [
                'id' => (int) $b->id,
                'year_id' => (int) $b->academic_year_id,
                'level_id' => (int) $b->academic_level_id,
                'level_sort' => (int) ($b->academicLevel?->sort_order ?? 0),
                'semester_term' => $termRaw,
                'semester_key' => $b->academic_level_id.':'.$termRaw,
                'semester_label' => $semesterLabel,
                'section_name' => (string) $b->name,
                'label' => $b->displayLabel(),
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $allBatches
     * @return array<string, mixed>
     */
    /**
     * @param  array{student_id?: int, batch_id?: int}  $prefill
     */
    private function feeGenerateAlpineInitial(array $allBatches, array $prefill = []): array
    {
        $batchId = (int) ($prefill['batch_id'] ?? 0) ?: (int) old('batch_id', 0);
        $studentId = (int) ($prefill['student_id'] ?? 0) ?: (int) old('student_id', 0);
        $academicYearId = '';
        $semesterKey = '';
        if ($batchId > 0) {
            foreach ($allBatches as $row) {
                if ((int) ($row['id'] ?? 0) === $batchId) {
                    $academicYearId = (string) ($row['year_id'] ?? '');
                    $semesterKey = (string) ($row['semester_key'] ?? '');

                    break;
                }
            }
        }

        return [
            'studentsUrl' => route('fees.generate.students'),
            'generatePrefillUrl' => route('fees.generate.student-prefill'),
            'allBatches' => $allBatches,
            'academicYearId' => $academicYearId,
            'semesterKey' => $semesterKey,
            'filterBatchId' => $batchId > 0 ? (string) $batchId : '',
            'batchId' => $batchId > 0 ? (string) $batchId : '',
            'studentId' => $studentId > 0 ? (string) $studentId : '',
            'selectedLabel' => '',
            'isEditMode' => false,
            'tuition' => (string) old('tuition_total', old('amount', '')),
            'discount' => (string) old('discount_amount', '0'),
            'asInstallments' => (bool) old('as_semester_installments', true),
            'inst1' => (string) old('installment_1', ''),
            'inst2' => (string) old('installment_2', ''),
            'inst3' => (string) old('installment_3', ''),
        ];
    }

    /**
     * @param  array<int, int>  $enrollmentIds
     * @return array<int, array{gross: string, discount: string}>
     */
    private function bulkTuitionPrefillByEnrollmentIds(int $instituteId, array $enrollmentIds): array
    {
        if ($enrollmentIds === []) {
            return [];
        }
        $charges = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->where('source', 'semester_installment')
            ->where('meta->bulk_semester_fee', true)
            ->orderByDesc('id')
            ->get(['id', 'enrollment_id', 'meta']);

        $byEnrollment = [];
        foreach ($charges as $charge) {
            $enrollmentId = (int) ($charge->enrollment_id ?? 0);
            if ($enrollmentId <= 0 || isset($byEnrollment[$enrollmentId])) {
                continue;
            }

            $meta = is_array($charge->meta) ? $charge->meta : [];
            $grossCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
            $discountCents = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : 0;
            if ($grossCents === null || $grossCents <= 0) {
                continue;
            }

            $byEnrollment[$enrollmentId] = [
                'gross' => MoneyAmount::formatMoneyDisplay((float) MoneyAmount::centsToDecimal($grossCents)),
                'discount' => MoneyAmount::formatMoneyDisplay((float) MoneyAmount::centsToDecimal(max(0, $discountCents))),
            ];
        }

        return $byEnrollment;
    }

    private function redirectAfterStudentFundChargeAction(Request $request, Student $student, ?string $status = null): RedirectResponse
    {
        $redirect = $request->input('_return') === 'edit-funds'
            ? redirect()->route('fees.edit-funds', ['student_id' => $student->id])
            : redirect()->route('students.fee-record', ['student' => $student, 'manage' => 1]);

        return $status !== null ? $redirect->with('status', $status) : $redirect;
    }

    private function assertStudentFundChargeInScope(int $instituteId, Student $student, FeeCharge $charge): void
    {
        abort_unless((int) $student->institute_id === $instituteId, 404);
        abort_unless((int) $charge->institute_id === $instituteId, 404);
        abort_unless((int) $charge->student_id === (int) $student->id, 404);
        abort_unless($this->isFundChargeRow($charge), 404);
    }

    private function isFundChargeRow(FeeCharge $charge): bool
    {
        return (string) $charge->source === 'fund' && $charge->fee_fund_id !== null;
    }

    private function fundChargeDeleteBlocked(FeeCharge $charge): bool
    {
        if ((float) $charge->paid_amount > 0) {
            return true;
        }

        return $charge->allocations()
            ->whereHas('payment', fn ($p) => $p->whereNull('voided_at'))
            ->exists();
    }

    private function fundChargeAmountUpdateBlocked(FeeCharge $charge): bool
    {
        $remaining = max(0.0, round((float) $charge->amount - (float) $charge->paid_amount, 2));

        return $remaining <= 0.009;
    }

    /**
     * @param  array<int, int>  $enrollmentIds
     * @return array<int, int>
     */
    private function enrollmentIdsWithIndividualSemesterTuition(int $instituteId, array $enrollmentIds): array
    {
        if ($enrollmentIds === []) {
            return [];
        }

        return FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->where('source', 'semester_installment')
            ->whereNull('fee_fund_id')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->distinct()
            ->pluck('enrollment_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function enrollmentHasIndividualSemesterTuition(int $instituteId, StudentBatchEnrollment $enrollment): bool
    {
        return in_array(
            (int) $enrollment->id,
            $this->enrollmentIdsWithIndividualSemesterTuition($instituteId, [(int) $enrollment->id]),
            true
        );
    }

    /**
     * @return array<int, int>|null null = no placement filter; [] = filter active but no matching batches
     */
    private function balanceSheetBatchIds(Request $request, int $instituteId): ?array
    {
        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        if ($batchId > 0) {
            $exists = Batch::query()
                ->where('institute_id', $instituteId)
                ->whereKey($batchId)
                ->exists();

            return $exists ? [$batchId] : [];
        }

        $yearId = $request->filled('academic_year_id') ? $request->integer('academic_year_id') : null;
        $semesterKey = trim((string) $request->query('semester_key', ''));

        if ($yearId === null && $semesterKey === '') {
            return null;
        }

        $query = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true);

        if ($yearId !== null) {
            $query->where('academic_year_id', $yearId);
        }

        if ($semesterKey !== '') {
            $parts = explode(':', $semesterKey, 2);
            $levelId = (int) ($parts[0] ?? 0);
            $term = $parts[1] ?? '';
            if ($levelId > 0) {
                $query->where('academic_level_id', $levelId);
            }
            if ($term !== '') {
                $query->where('semester_term', $term);
            } else {
                $query->where(function ($w): void {
                    $w->whereNull('semester_term')->orWhere('semester_term', '');
                });
            }
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @param  array<int, int>|null  $batchIds
     */
    private function applyBalanceSheetBatchScope($query, ?array $batchIds, string $mode): void
    {
        if ($batchIds === null) {
            return;
        }

        if ($batchIds === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        if ($mode === 'charge') {
            $query->where(function ($w) use ($batchIds): void {
                $w->whereIn('batch_id', $batchIds)
                    ->orWhereHas('enrollment', fn ($e) => $e->whereIn('batch_id', $batchIds));
            });

            return;
        }

        $query->whereHas('enrollment', fn ($e) => $e->whereIn('batch_id', $batchIds));
    }

    /**
     * @param  array<int, array<string, mixed>>  $allBatches
     * @return array<string, mixed>
     */
    private function balanceSheetFilterInitial(Request $request, array $allBatches): array
    {
        $initial = [
            'allBatches' => $allBatches,
            'academicYearId' => '',
            'semesterKey' => '',
            'batchId' => '',
        ];

        if ($request->filled('batch_id')) {
            $batchId = $request->integer('batch_id');
            foreach ($allBatches as $row) {
                if ((int) ($row['id'] ?? 0) === $batchId) {
                    $initial['academicYearId'] = (string) ($row['year_id'] ?? '');
                    $initial['semesterKey'] = (string) ($row['semester_key'] ?? '');
                    $initial['batchId'] = (string) $batchId;

                    return $initial;
                }
            }
        }

        if ($request->filled('academic_year_id')) {
            $initial['academicYearId'] = (string) $request->integer('academic_year_id');
        }
        if ($request->filled('semester_key')) {
            $initial['semesterKey'] = (string) $request->query('semester_key');
        }

        return $initial;
    }

    /**
     * @param  array<int, int>|null  $batchIds
     */
    private function balanceSheetFilterLabel(Request $request, int $instituteId, ?array $batchIds): string
    {
        if ($batchIds === null) {
            return '';
        }

        if ($batchIds === []) {
            return 'No matching section';
        }

        if ($request->filled('batch_id') && count($batchIds) === 1) {
            $batch = Batch::query()
                ->where('institute_id', $instituteId)
                ->with(['academicLevel', 'academicYear'])
                ->find($batchIds[0]);

            return $batch?->displayLabel() ?? '';
        }

        $sample = Batch::query()
            ->where('institute_id', $instituteId)
            ->whereIn('id', $batchIds)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->first();

        if ($sample === null) {
            return '';
        }

        $semesterLabel = $sample->semesterPickerLabel();
        if ($request->filled('academic_year_id')) {
            $year = AcademicYear::query()
                ->where('institute_id', $instituteId)
                ->find($request->integer('academic_year_id'));
            $yearTitle = $year !== null
                ? Batch::formatAcademicYearTitleForDisplay(trim((string) $year->title))
                : '';

            return trim($semesterLabel.($yearTitle !== '' ? ' · '.$yearTitle : ''));
        }

        return $semesterLabel;
    }

    private function removeReplaceableSemesterInstallments(int $instituteId, StudentBatchEnrollment $enrollment, Batch $batch): int
    {
        $baseQuery = FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->where('source', 'semester_installment')
            ->whereNull('fee_fund_id')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            });

        $hasPaidOrAllocated = (clone $baseQuery)
            ->where(function ($q): void {
                $q->whereRaw('COALESCE(paid_amount, 0) > 0')
                    ->orWhereHas('allocations.payment', fn ($p) => $p->whereNull('voided_at'));
            })
            ->exists();
        if ($hasPaidOrAllocated) {
            throw ValidationException::withMessages([
                'student_id' => 'This student already has semester installment lines with money received or allocated to receipts. Void or adjust those first, then save again.',
            ]);
        }

        $removed = 0;
        $stale = (clone $baseQuery)
            ->whereRaw('COALESCE(paid_amount, 0) <= 0')
            ->whereDoesntHave('allocations', fn ($q) => $q->whereHas('payment', fn ($p) => $p->whereNull('voided_at')))
            ->lockForUpdate()
            ->orderBy('id')
            ->get();
        foreach ($stale as $old) {
            $this->ledger->postChargeVoid(
                $old,
                'Replaced by a new semester tuition posting for '.$batch->displayLabel().'.'
            );
            $old->delete();
            $removed++;
        }

        return $removed;
    }

    private function commonFormData(): array
    {
        $instituteId = $this->defaultInstitute()->id;

        return [
            'batches' => Batch::forDropdown($instituteId),
            'students' => Student::query()->where('institute_id', $instituteId)->orderByRollNo()->get(),
            'funds' => FeeFund::query()->where('institute_id', $instituteId)->where('is_active', true)->orderBy('name')->get(),
            'packages' => FeePackage::query()->where('institute_id', $instituteId)->where('is_active', true)->with('batch')->orderBy('name')->get(),
        ];
    }
}
