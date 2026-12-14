<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Enquiry;
use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentPreviousEducation;
use App\Models\User;
use App\Services\AdmissionFeeChargeService;
use App\Services\FeeLedgerService;
use App\Services\StudentAcademicHistoryService;
use App\Services\StudentAdvanceEnrollmentService;
use App\Services\StudentFeePickerService;
use App\Services\StudentPermanentDeleteService;
use App\Services\StudentProfileExportService;
use App\Support\CollegeLogoForPdf;
use App\Support\FeeChargeLabel;
use App\Support\InstituteBranding;
use App\Support\MoneyAmount;
use App\Support\PortalCredentials;
use App\Support\PostedSemesterTuitionSummary;
use App\Support\SemesterLabel;
use App\Support\StoredPublicPath;
use App\Support\StudentAdmissionFeeSnapshot;
use App\Support\StudentContactPhones;
use App\Support\StudentRoll;
use App\Support\StudentRosterFilter;
use App\Support\StudentSearch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * Student directory and profile — plain queries, eager load to avoid N+1.
 */
class StudentController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private AdmissionFeeChargeService $admissionFeeCharges,
        private StudentProfileExportService $profileExport,
        private StudentPermanentDeleteService $studentPermanentDelete,
        private StudentFeePickerService $studentFeePicker,
    ) {}

    public function index(Request $request): View|Response
    {
        $ctx = $this->studentIndexQueryContext($request);
        $query = $ctx['query'];
        $students = (clone $query)
            ->orderByRollNo()
            ->paginate(20)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->view('lms.students.partials.index-results', array_merge($ctx, compact('students')));
        }

        return view('lms.students.index', array_merge($ctx, compact('students')));
    }

    public function exportFilteredRoster(Request $request): Response|RedirectResponse
    {
        $allowed = array_keys($this->profileExport->exportableColumnLabels());
        $request->validate([
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string', Rule::in($allowed)],
        ]);

        $ctx = $this->studentIndexQueryContext($request);
        $rows = (clone $ctx['query'])
            ->orderByRollNo()
            ->get();

        if ($rows->isEmpty()) {
            return redirect()
                ->route('students.roster-export', $request->except(['page', 'columns']))
                ->withErrors(['export' => 'No students match these filters — nothing was exported.'])
                ->withInput();
        }

        $columnKeys = array_values(array_unique($request->input('columns', [])));
        $includeInstallments = array_intersect(
            $columnKeys,
            ['semester_installment_1', 'semester_installment_2', 'semester_installment_3'],
        ) !== [];

        $summaryParts = array_filter([
            'Status: '.$ctx['status'],
            $ctx['filterBatch'] !== null ? 'Section: '.$ctx['filterBatch']->displayLabel() : null,
            $ctx['gender'] !== '' ? 'Gender: '.ucfirst($ctx['gender']) : null,
            $ctx['q'] !== '' ? 'Search: '.$ctx['q'] : null,
            $includeInstallments ? 'Includes posted semester installments (3 columns)' : null,
        ]);
        $summary = implode(' · ', $summaryParts);

        $spreadsheet = $this->profileExport->buildRosterSpreadsheet($rows, $summary, $columnKeys);
        $fileBase = $ctx['filterBatch'] !== null
            ? Str::slug($ctx['filterBatch']->name.'-roster')
            : 'students-roster';
        $filename = $fileBase.'-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function rosterExportForm(Request $request): View
    {
        $ctx = $this->studentIndexQueryContext($request);
        $matchCount = (clone $ctx['query'])->count();
        $columnLabels = $this->profileExport->exportableColumnLabels();
        $defaultKeys = $this->profileExport->defaultRosterColumnKeys();

        return view('lms.students.roster-export', array_merge($ctx, compact('matchCount', 'columnLabels', 'defaultKeys')));
    }

    /**
     * Shared filter UI + base query for the student directory and roster export.
     *
     * @return array{
     *     query: Builder,
     *     status: string,
     *     academicYearId: ?int,
     *     academicLevelId: ?int,
     *     batchId: ?int,
     *     academicYears: Collection,
     *     levelsForFilter: Collection,
     *     batchesForFilter: Collection,
     *     q: string,
     *     filterYear: ?AcademicYear,
     *     filterLevel: ?AcademicLevel,
     *     filterBatch: ?Batch,
     *     feeOrphans: bool,
     *     feeOrphanInstituteCount: int,
     * }
     */
    protected function studentIndexQueryContext(Request $request): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $feeOrphans = $request->boolean('fee_orphans');

        $status = $request->query('status', 'active');
        if (! in_array($status, ['active', 'inactive', 'all'], true)) {
            $status = 'active';
        }

        $context = StudentRosterFilter::buildContext($request, $instituteId);
        $gender = StudentRosterFilter::parseGender($request);
        $batchId = $context['batchId'];
        $q = $context['q'];

        $query = Student::query()
            ->where('institute_id', $instituteId)
            ->with([
                'currentEnrollment.batch.academicLevel',
                'currentEnrollment.batch.academicYear',
                'latestEnrollment.batch.academicLevel',
                'latestEnrollment.batch.academicYear',
            ]);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($q !== '') {
            StudentSearch::applyToStudentQuery($query, $q, [
                'include_cnic' => true,
                'include_phones' => true,
                'institute_id' => $instituteId,
            ]);
        }

        StudentRosterFilter::applyGender($query, $gender);

        if (! $feeOrphans) {
            StudentRosterFilter::applySection($query, $batchId);
        } else {
            $query->whereHas('feeCharges', fn ($c) => $c->where('institute_id', $instituteId))
                ->whereDoesntHave('enrollments', function ($e) use ($instituteId): void {
                    $e->where('status', 'active')
                        ->whereNull('left_on')
                        ->whereHas('batch', fn ($b) => $b->where('institute_id', $instituteId));
                });
        }

        $feeOrphanInstituteCount = (int) Student::query()
            ->where('institute_id', $instituteId)
            ->whereHas('feeCharges', fn ($c) => $c->where('institute_id', $instituteId))
            ->whereDoesntHave('enrollments', function ($e) use ($instituteId): void {
                $e->where('status', 'active')
                    ->whereNull('left_on')
                    ->whereHas('batch', fn ($b) => $b->where('institute_id', $instituteId));
            })
            ->count();

        return array_merge($context, [
            'query' => $query,
            'status' => $status,
            'feeOrphans' => $feeOrphans,
            'feeOrphanInstituteCount' => $feeOrphanInstituteCount,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->filled('enquiry_id')) {
            $enquiry = Enquiry::query()
                ->where('institute_id', $this->defaultInstitute()->id)
                ->find($request->integer('enquiry_id'));

            if ($enquiry === null || ! $enquiry->isRecommendedForAdmission()) {
                $redirect = $request->query('return') === 'interviews'
                    ? route('interviews.index')
                    : route('enquiries.index');

                return redirect($redirect)
                    ->withErrors(['admit' => 'Only applicants with Recommended interview status can be admitted.']);
            }
        }

        $batches = Batch::forDropdown($this->defaultInstitute()->id);

        $feeFunds = FeeFund::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('lms.students.create', compact('batches', 'feeFunds'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isQuickAdmission = $request->boolean('quick_admission');
        $saveStep = $request->filled('save_step') ? $request->integer('save_step') : null;
        $isStepSave = $saveStep !== null && $saveStep >= 1 && $saveStep <= 4;

        if ($isQuickAdmission) {
            $request->merge([
                'enrolled_on' => $request->input('enrolled_on') ?: now()->toDateString(),
                'gender' => 'unspecified',
            ]);
        }
        $prevEducation = $request->input('prev_education');
        if (is_array($prevEducation)) {
            foreach ($prevEducation as $i => $row) {
                if (! is_array($row)) {
                    continue;
                }
                if (($row['year'] ?? '') === '') {
                    $prevEducation[$i]['year'] = null;
                }
                if (($row['completion_status'] ?? '') === '') {
                    $prevEducation[$i]['completion_status'] = null;
                }
            }
            $request->merge(['prev_education' => $prevEducation]);
        }

        $request->merge([
            'roll_no' => StudentRoll::normalize((string) $request->input('roll_no', '')),
        ]);
        $this->mergeContactPhoneInputs($request);

        $validated = $request->validate([
            'quick_admission' => ['nullable', 'boolean'],
            'save_step' => ['nullable', 'integer', 'min:1', 'max:4'],
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'roll_no' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $batch = Batch::query()->find($request->integer('batch_id'));
                    if (! is_string($value) || $value === '' || $batch === null) {
                        return;
                    }
                    if (StudentRoll::isActiveRollTakenInInstitute($value, (int) $batch->institute_id, null)) {
                        $fail('This roll number is already assigned to another active student in your institute.');
                    }
                },
            ],
            'enrolled_on' => [$isQuickAdmission ? 'nullable' : 'required', 'date'],
            'admission_no' => ['nullable', 'string', 'max:64'],
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'gender' => [$isQuickAdmission ? 'nullable' : 'required', 'string', 'in:male,female,other,unspecified'],
            'date_of_birth' => ['nullable', 'date'],
            'cnic' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            ...$this->contactPhoneValidationRules(),
            'address' => ['nullable', 'string', 'max:2000'],
            'reference_note' => ['nullable', 'string', 'max:512'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'tuition_preview' => ['nullable', 'numeric', 'min:0'],
            'concession_preview' => ['nullable', 'numeric', 'min:0'],
            'final_fee_preview' => ['nullable', 'numeric', 'min:0'],
            'installment_preview' => ['nullable', 'array'],
            'installment_preview.*.amount' => ['nullable', 'numeric', 'min:0'],
            'fund_rows' => ['nullable', 'array'],
            'fund_rows.*.fee_fund_id' => [
                'nullable',
                'integer',
                Rule::exists('fee_funds', 'id')->where(function ($q) use ($request): void {
                    $batch = Batch::query()->find($request->integer('batch_id'));
                    if ($batch !== null) {
                        $q->where('institute_id', $batch->institute_id);
                    }
                }),
            ],
            'fund_rows.*.label' => ['nullable', 'string', 'max:128'],
            'fund_rows.*.amount' => ['nullable', 'numeric', 'min:0'],
            'prev_education' => ['nullable', 'array'],
            'prev_education.*.institute_name' => ['nullable', 'string', 'max:255'],
            'prev_education.*.degree' => ['nullable', 'string', 'max:255'],
            'prev_education.*.completion_status' => ['nullable', 'string', Rule::in(array_keys(StudentPreviousEducation::examTypeOptions()))],
            'prev_education.*.year' => ['nullable', 'string', 'max:32'],
            'prev_education.*.grade_or_marks' => ['nullable', 'string', 'max:64'],
            'prev_education.*.roll_no' => ['nullable', 'string', 'max:64'],
            'prev_education.*.reg_no' => ['nullable', 'string', 'max:64'],
            'prev_education.*.keep_certificate_path' => ['nullable', 'string', 'max:512'],
            'prev_education.*.certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg', 'max:4096'],
            'admission_confirm' => [($isQuickAdmission || $isStepSave) ? 'nullable' : 'accepted'],
            'from_enquiry_id' => ['nullable', 'integer', 'exists:enquiries,id'],
        ]);

        if ($isQuickAdmission) {
            $validated['enrolled_on'] = $validated['enrolled_on'] ?? now()->toDateString();
            $validated['gender'] = $validated['gender'] ?? 'unspecified';
        }

        if (($validated['from_enquiry_id'] ?? null) !== null) {
            $enquiry = Enquiry::query()->find($validated['from_enquiry_id']);
            if ($enquiry === null || ! $enquiry->isRecommendedForAdmission()) {
                throw ValidationException::withMessages([
                    'from_enquiry_id' => 'Only applicants with Recommended interview status can be admitted.',
                ]);
            }
        }

        $batch = Batch::query()->findOrFail($validated['batch_id']);

        $picturePath = null;
        if ($request->hasFile('photo')) {
            $picturePath = StoredPublicPath::store($request->file('photo'), 'students/photos');
        }

        $student = null;
        $createdEnrollment = null;

        DB::transaction(function () use ($validated, $batch, $picturePath, $request, &$student, &$createdEnrollment): void {
            $fromEnquiryId = $validated['from_enquiry_id'] ?? null;

            $fee = $this->buildAdmissionFeePayload($validated);

            $student = Student::query()->create([
                'institute_id' => $batch->institute_id,
                'user_id' => null,
                'admission_no' => $validated['admission_no'] ?? null,
                'full_name' => $validated['full_name'],
                'father_name' => $validated['father_name'],
                'email' => $validated['email'] ?? null,
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'student_mobile' => $validated['student_mobile'] ?? null,
                'parent_mobile' => $validated['parent_mobile'] ?? null,
                'address' => $validated['address'] ?? null,
                'reference_note' => $validated['reference_note'] ?? null,
                'picture_path' => $picturePath,
                'admission_tuition_total' => $fee['tuitionTotal'],
                'admission_concession_amount' => $fee['concession'],
                'admission_final_fee' => $fee['finalFee'],
                'admission_fund_rows' => $fee['fundRows'],
                'admission_installments' => $fee['installments'],
                'is_active' => true,
            ]);

            $createdEnrollment = StudentBatchEnrollment::query()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'roll_no' => $validated['roll_no'],
                'enrolled_on' => $validated['enrolled_on'],
                'status' => 'active',
            ]);

            $this->syncPreviousEducations($student, $request, (array) ($validated['prev_education'] ?? []));

            if ($fromEnquiryId !== null) {
                $enquiry = Enquiry::query()->find($fromEnquiryId);
                if ($enquiry !== null && (int) $enquiry->institute_id === (int) $batch->institute_id) {
                    $enquiry->update([
                        'status' => Enquiry::STATUS_CONVERTED,
                        'converted_student_id' => $student->id,
                    ]);
                }
            }
        });

        if ($createdEnrollment !== null) {
            $this->admissionFeeCharges->syncAdmissionCharges($student->fresh(), $createdEnrollment);
        }

        $student->refresh()->load('currentEnrollment', 'user');
        $portalPassword = StudentRoll::defaultPortalPassword($validated['roll_no']);
        $portalCreated = $portalPassword !== null
            && $this->syncStudentPortalPassword($student, $portalPassword) !== 'skipped';

        if ($isQuickAdmission) {
            return redirect()
                ->route('students.enrollment-slip.print', $student)
                ->with('status', $portalCreated
                    ? 'Student saved. Portal login uses roll number as password (shown on this slip).'
                    : 'Student saved. Print the enrollment slip and add remaining details from the profile when ready.');
        }

        if ($isStepSave) {
            $status = $portalCreated
                ? 'Student saved. Portal login uses roll number as password. Continue with the remaining steps when ready.'
                : 'Student saved. Continue with the remaining steps when ready.';

            $redirect = redirect()
                ->route('students.edit', ['student' => $student, 'step' => $saveStep])
                ->with('status', $status);

            if ($portalCreated) {
                $redirect->with('new_student_credentials', [
                    'roll_display' => StudentRoll::display($student->currentEnrollment?->roll_no),
                    'password' => $portalPassword,
                ]);
            }

            return $redirect;
        }

        $redirect = redirect()
            ->route('students.index', ['status' => 'active'])
            ->with('status', $portalCreated
                ? 'Student created and placed in the selected batch. Portal login uses roll number as password (shown once below).'
                : 'Student created and placed in the selected batch.');

        if ($portalCreated) {
            $redirect->with('new_student_credentials', [
                'roll_display' => StudentRoll::display($student->currentEnrollment?->roll_no),
                'password' => $portalPassword,
            ]);
        }

        return $redirect;
    }

    public function show(Student $student): View
    {
        $student->load([
            'user',
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with(['batch.academicLevel', 'batch.academicYear']),
            'previousEducations',
        ]);

        $this->hydrateAdmissionSnapshotFromCurrentSemesterLedger($student);
        $student->refresh()->load([
            'user',
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with(['batch.academicLevel', 'batch.academicYear']),
            'previousEducations',
        ]);

        $postedSemesterTuitionSummaries = $this->postedTuitionSummariesForCurrentEnrollment($student);
        $currentEnrollmentFeeSummary = $this->currentEnrollmentFeeSummaryForStudent($student);

        return view('lms.students.show', compact(
            'student',
            'postedSemesterTuitionSummaries',
            'currentEnrollmentFeeSummary',
        ));
    }

    public function progress(Request $request, Student $student, StudentAcademicHistoryService $history): View
    {
        $student->load(['user', 'currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear']);
        $blocks = $history->progressSummary($student);
        $focusEnrollmentId = $request->integer('enrollment') ?: null;

        return view('lms.students.progress', [
            'student' => $student,
            'blocks' => $blocks,
            'focusEnrollmentId' => $focusEnrollmentId > 0 ? $focusEnrollmentId : null,
        ]);
    }

    public function managePortalLogin(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        $plain = $validated['password'] ?? '';
        if ($plain === '') {
            $plain = Str::password(12, symbols: false);
        }

        $user = $student->user_id ? User::query()->find($student->user_id) : null;
        if ($user !== null) {
            if (User::query()->where('email', $validated['email'])->where('id', '!=', $user->id)->exists()) {
                return back()->withErrors(['email' => 'Email is already used by another account.']);
            }
            PortalCredentials::applyPassword($user, $plain);
            $user->fill([
                'name' => $student->full_name,
                'email' => $validated['email'],
                'role' => 'student',
            ]);
            $user->save();
        } else {
            $user = new User([
                'name' => $student->full_name,
                'email' => $validated['email'],
                'role' => 'student',
            ]);
            PortalCredentials::applyPassword($user, $plain);
            $user->save();
            $student->update(['user_id' => $user->id]);
        }

        if ($student->email !== $validated['email']) {
            $student->update(['email' => $validated['email']]);
        }

        $student->refresh()->load('currentEnrollment');

        return redirect()
            ->route('students.show', $student)
            ->with('new_student_credentials', [
                'roll_display' => StudentRoll::display($student->currentEnrollment?->roll_no),
                'password' => $plain,
            ])
            ->with('status', 'Student portal login saved. Copy roll number and password below — password is shown once.');
    }

    public function accountsIndex(Request $request): View|Response
    {
        $ctx = $this->studentAccountsQueryContext($request);
        $sections = $this->studentAccountsSections($ctx);
        $studentTotal = collect($sections)->sum(fn (array $section): int => $section['students']->count());

        if ($request->ajax()) {
            return response()->view('lms.students.partials.accounts-results', array_merge($ctx, compact('sections', 'studentTotal')));
        }

        return view('lms.students.accounts', array_merge($ctx, compact('sections', 'studentTotal')));
    }

    public function accountsUpdate(Request $request, Student $student): RedirectResponse
    {
        $this->assertStudentInDefaultInstitute($student);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $result = $this->syncStudentPortalPassword($student, $validated['password']);
        if ($result === 'skipped') {
            return back()->withErrors(['password' => 'Could not save password — check that the student has a valid email for portal login.']);
        }

        return redirect()
            ->route('students.accounts.index', StudentRosterFilter::requestFilterParams($request))
            ->with('status', 'Password updated for '.StudentRoll::display($student->fresh(['currentEnrollment'])->currentEnrollment?->roll_no).'.');
    }

    /**
     * @return 'updated'|'created'|'skipped'
     */
    protected function syncStudentPortalPassword(Student $student, string $plain): string
    {
        $plain = trim($plain);
        if ($plain === '') {
            return 'skipped';
        }

        $user = $student->user_id ? User::query()->find($student->user_id) : null;

        if ($user !== null) {
            if ($user->role !== 'student') {
                return 'skipped';
            }
            PortalCredentials::applyPassword($user, $plain);
            $user->fill(['name' => $student->full_name]);
            $user->save();

            return 'updated';
        }

        $email = trim((string) $student->email);
        if ($email === '') {
            $slug = Str::slug((string) config('app.name'), '');
            $slug = $slug !== '' ? $slug : 'lms';
            $email = 'student'.$student->id.'@'.$slug.'.portal';
        }

        if (User::query()->where('email', $email)->exists()) {
            return 'skipped';
        }

        $user = new User([
            'name' => $student->full_name,
            'email' => $email,
            'role' => 'student',
        ]);
        PortalCredentials::applyPassword($user, $plain);
        $user->save();
        $student->update(['user_id' => $user->id]);

        if ($student->email === null || trim((string) $student->email) === '') {
            $student->update(['email' => $email]);
        }

        return 'created';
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
    protected function studentAccountsQueryContext(Request $request): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $context = StudentRosterFilter::buildContext($request, $instituteId);
        $gender = StudentRosterFilter::parseGender($request);
        $q = $context['q'];

        $query = Student::query()
            ->where('institute_id', $instituteId)
            ->with([
                'user',
                'currentEnrollment.batch.academicLevel',
                'currentEnrollment.batch.academicYear',
                'latestEnrollment.batch.academicLevel',
                'latestEnrollment.batch.academicYear',
            ]);

        if ($q !== '') {
            StudentSearch::applyToStudentQuery($query, $q, [
                'institute_id' => $instituteId,
            ]);
        }

        StudentRosterFilter::applyGender($query, $gender);

        return array_merge($context, [
            'query' => $query,
        ]);
    }

    /**
     * @param  array{
     *     query: Builder,
     *     batchId: ?int,
     *     batchesForFilter: Collection,
     *     q: string,
     *     filterBatch: ?Batch,
     * }  $ctx
     * @return list<array{label: string, batch: ?Batch, students: Collection<int, Student>}>
     */
    protected function studentAccountsSections(array $ctx): array
    {
        /** @var Collection<int, Student> $students */
        $students = (clone $ctx['query'])
            ->orderByRollNo()
            ->get();

        $activeStudents = $students->where('is_active', true)->values();
        $inactiveStudents = $students->where('is_active', false)->values();

        if ($ctx['batchId'] !== null) {
            $inactiveStudents = $inactiveStudents
                ->filter(fn (Student $student): bool => (int) ($student->rosterEnrollment()?->batch_id ?? 0) === (int) $ctx['batchId'])
                ->values();
        }

        /** @var Collection<int, Collection<int, Student>> $studentsByBatch */
        $studentsByBatch = $activeStudents->groupBy(
            fn (Student $student): int => (int) ($student->currentEnrollment?->batch_id ?? 0),
        );

        $batches = $ctx['batchesForFilter'];
        if ($ctx['batchId'] !== null) {
            $batches = $batches->where('id', $ctx['batchId'])->values();
        }

        $sections = [];
        foreach ($batches as $batch) {
            $batchStudents = $studentsByBatch
                ->get((int) $batch->id, collect())
                ->sortBy(fn (Student $student): string => StudentRoll::sortKey($student->currentEnrollment?->roll_no))
                ->values();

            if ($batchStudents->isEmpty()) {
                continue;
            }

            $sections[] = [
                'label' => $batch->displayLabel(),
                'batch' => $batch,
                'students' => $batchStudents,
            ];
        }

        $unassigned = $studentsByBatch
            ->get(0, collect())
            ->sortBy(fn (Student $student): string => StudentRoll::sortKey($student->currentEnrollment?->roll_no))
            ->values();

        if ($unassigned->isNotEmpty()) {
            $sections[] = [
                'label' => 'No active section',
                'batch' => null,
                'students' => $unassigned,
            ];
        }

        if ($inactiveStudents->isNotEmpty()) {
            $sections[] = [
                'label' => 'Inactive students',
                'batch' => null,
                'is_inactive_section' => true,
                'students' => $inactiveStudents
                    ->sortBy(fn (Student $student): string => StudentRoll::sortKey($student->rosterEnrollment()?->roll_no))
                    ->values(),
            ];
        }

        return $sections;
    }

    protected function assertStudentInDefaultInstitute(Student $student): void
    {
        abort_unless((int) $student->institute_id === (int) $this->defaultInstitute()->id, 404);
    }

    public function operations(Request $request): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $student = null;
        $hub = null;

        $studentId = $request->integer('student_id');
        if ($studentId > 0) {
            $student = Student::query()
                ->where('institute_id', $instituteId)
                ->with([
                    'currentEnrollment.batch.academicLevel',
                    'currentEnrollment.batch.academicYear',
                    'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->with(['batch.academicLevel', 'batch.academicYear']),
                ])
                ->findOrFail($studentId);

            $feeData = $this->prepareFeeLedgerViewData(
                $student,
                allowFundChargeActions: false,
                syncChargesOnLoad: false,
                includeLedgerRows: false,
            );
            $hub = [
                'totals' => $feeData['totals'],
                'packageDetailsRows' => $feeData['packageDetailsRows'],
                'packageYear' => $feeData['packageYear'],
                'headerRoll' => $feeData['headerRoll'],
                'headerSemester' => $feeData['headerSemester'],
            ];
        }

        $user = $request->user();

        return view('lms.students.operations', [
            'student' => $student,
            'hub' => $hub,
            'searchUrl' => route('students.operations.search', [], false),
            'operationsUrl' => route('students.operations', [], false),
            'canReceiveFees' => $user?->canAccessRoute('fees.receipts.students') ?? false,
            'canAccessStudents' => $user?->canAccessRoute('students.show') ?? false,
            'canAccessFees' => $user?->canAccessRoute('fees.generate') ?? false,
        ]);
    }

    public function operationsSearch(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $q = trim((string) $request->query('q', ''));

        return response()->json(
            $this->studentFeePicker->searchOperationsRows(
                $instituteId,
                $q,
                StudentFeePickerService::SEARCH_LIMIT,
            ),
        );
    }

    public function feeRecord(Request $request, Student $student): View
    {
        return view('lms.students.fee-record', $this->prepareFeeLedgerViewData($student, $request->boolean('manage')));
    }

    /**
     * @return array<string, mixed>
     */
    public function feeLedgerPresentationData(Student $student, bool $allowFundChargeActions = false): array
    {
        return $this->prepareFeeLedgerViewData($student, $allowFundChargeActions);
    }

    /**
     * Print-only fee ledger (main table + package + summary), no app chrome.
     */
    public function feeRecordPrint(Student $student): View
    {
        return view('lms.students.fee-record-print', $this->prepareFeeLedgerViewData($student));
    }

    public function enrollmentSlipPrint(Student $student): View
    {
        $this->assertStudentBelongsToDefaultInstitute($student);

        $student->load([
            'user',
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
        ]);

        $institute = $this->defaultInstitute();
        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        $storedRoll = $student->currentEnrollment?->roll_no;
        $rollDisplay = StudentRoll::displayOrNull($storedRoll) ?? '—';
        $portalPassword = $student->user?->portal_password
            ?? StudentRoll::defaultPortalPassword($storedRoll);

        return view('lms.students.enrollment-slip-print', [
            'student' => $student,
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'lmsQrDataUrl' => InstituteBranding::enrollmentSlipLmsQrDataUrl(),
            'whatsappQrDataUrl' => InstituteBranding::enrollmentSlipWhatsappQrDataUrl(),
            'contactFooter' => InstituteBranding::printContactFooter(),
            'batchLabel' => $student->currentEnrollment?->batch?->displayLabel() ?? '—',
            'rollDisplay' => $rollDisplay,
            'portalPassword' => $portalPassword,
            'portalUrl' => url('/?portal=student'),
        ]);
    }

    public function exportProfileForm(Student $student): View
    {
        $this->assertStudentBelongsToDefaultInstitute($student);

        $columnLabels = $this->profileExport->exportableColumnLabels();
        $defaultKeys = array_keys($columnLabels);

        return view('lms.students.profile-export', compact('student', 'columnLabels', 'defaultKeys'));
    }

    public function exportProfileDownload(Request $request, Student $student): Response
    {
        $this->assertStudentBelongsToDefaultInstitute($student);

        $allowed = array_keys($this->profileExport->exportableColumnLabels());
        $validated = $request->validate([
            'format' => ['required', 'string', 'in:excel,pdf'],
            'columns' => ['nullable', 'array'],
            'columns.*' => ['string', Rule::in($allowed)],
        ]);

        if ($validated['format'] === 'excel') {
            $keys = array_values(array_unique($validated['columns'] ?? []));
            if ($keys === []) {
                return back()->withErrors(['columns' => 'Select at least one column for the Excel file.'])->withInput();
            }
            $spreadsheet = $this->profileExport->buildSpreadsheet($student, $keys);
            $filename = Str::slug($student->full_name).'-student-profile.xlsx';

            return response()->streamDownload(function () use ($spreadsheet): void {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $keys = $allowed;
        $data = $this->profileExport->pdfViewData($student, $keys, (string) $this->defaultInstitute()->name);
        $filename = Str::slug($student->full_name).'-student-profile.pdf';

        return Pdf::loadView('lms.students.profile-export-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /** Fee ledger payload for student portal read-only pages. */
    public function portalFeeLedgerData(Student $student): array
    {
        $data = $this->prepareFeeLedgerViewData($student);
        $data['semesterSummaries'] = $this->buildPortalFeeLedgerSummaries($student);

        return $data;
    }

    /**
     * @return array{
     *     student: Student,
     *     totals: array{charged: float, allocated_on_charges: float, receipts: float, outstanding: float},
     *     ledgerSections: list<array{enrollment: StudentBatchEnrollment, label: string, class_line: string, rows: list<array<string, mixed>>}>,
     *     orphanLedger: list<array<string, mixed>>,
     *     headerRoll: ?string,
     *     headerSemester: string,
     *     packageYear: string,
     *     packageDetailsRows: list<array{semester: string, total_fee: ?float, concession: ?float, final_fee: ?float}>,
     *     hasSemesterLedgerRows: bool,
     *     hasOrphanLedgerRows: bool,
     *     allow_fund_charge_actions: bool,
     * }
     */
    protected function prepareFeeLedgerViewData(
        Student $student,
        bool $allowFundChargeActions = false,
        bool $syncChargesOnLoad = true,
        bool $includeLedgerRows = true,
    ): array {
        $student->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->with(['batch.academicLevel', 'batch.academicYear']),
        ]);

        $currentEnrollment = $student->currentEnrollment;

        if ($syncChargesOnLoad) {
            $enrollmentIds = $student->enrollments
                ->map(static fn (StudentBatchEnrollment $enrollment): int => (int) $enrollment->id)
                ->all();
            $enrollmentsWithTuition = $this->admissionFeeCharges->enrollmentIdsWithInstallmentTuition(
                (int) $student->id,
                $enrollmentIds,
            );

            foreach ($student->enrollments as $enrollment) {
                // Advance placements are billed intentionally from Receive fees / Funds —
                // do not auto-seed admission tuition onto future-semester rows.
                if ((string) $enrollment->status !== 'active') {
                    continue;
                }
                if (! isset($enrollmentsWithTuition[(int) $enrollment->id])) {
                    $this->admissionFeeCharges->ensureTuitionLedgerLines($student, $enrollment);
                }
            }
            if ($currentEnrollment !== null && $this->studentNeedsAdmissionFundSync($student, $currentEnrollment)) {
                $this->admissionFeeCharges->syncAdmissionCharges(
                    $student,
                    $currentEnrollment,
                    fundsOnly: true,
                    refreshStudent: false,
                );
            }

            $feeLedger = app(FeeLedgerService::class);
            if ($feeLedger->studentHasDuplicateUnpaidFundCharges((int) $student->id)) {
                $feeLedger->collapseDuplicateUnpaidFundCharges((int) $student->id);
            }
        }

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->with(['batch', 'enrollment', 'fund'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();
        $charges = $this->visibleLedgerCharges($charges);

        $chargesByEnrollment = $charges->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0);
        $semesterNoByEnrollment = $this->semesterNoLabelsByEnrollmentForStudent($student);

        if ($includeLedgerRows) {
            $payments = FeePayment::query()
                ->where('student_id', $student->id)
                ->with([
                    'allocations' => fn ($q) => $q->orderBy('id')->with('charge'),
                    'enrollment.batch',
                ])
                ->orderBy('paid_on')
                ->orderBy('id')
                ->get();

            $paymentsActive = $payments->filter(fn (FeePayment $p) => $p->voided_at === null);
            $receiptsTotal = (float) $paymentsActive->sum('amount');
        } else {
            $payments = collect();
            $paymentsActive = collect();
            $receiptsTotal = (float) FeePayment::query()
                ->where('student_id', $student->id)
                ->whereNull('voided_at')
                ->sum('amount');
        }

        $totals = [
            'charged' => (float) $charges->sum('amount'),
            'allocated_on_charges' => (float) $charges->sum('paid_amount'),
            'receipts' => $receiptsTotal,
        ];
        $totals['outstanding'] = $totals['charged'] - $totals['allocated_on_charges'];

        $ledgerSections = [];
        $orphanLedger = [];

        if ($includeLedgerRows) {
            foreach ($student->enrollments as $enrollment) {
                $eid = $enrollment->id;
                $semCharges = $chargesByEnrollment->get($eid, collect());
                $semPayments = $paymentsActive
                    ->map(function (FeePayment $payment) use ($eid): ?FeePayment {
                        $allocations = $payment->allocations;
                        if ($allocations->isEmpty()) {
                            return (int) $payment->enrollment_id === (int) $eid ? $payment : null;
                        }

                        $matching = $allocations->filter(function ($alloc) use ($eid): bool {
                            return (int) ($alloc->charge?->enrollment_id ?? 0) === (int) $eid;
                        })->values();

                        if ($matching->isEmpty()) {
                            return null;
                        }

                        $copy = clone $payment;
                        $copy->setRelation('allocations', $matching);

                        return $copy;
                    })
                    ->filter()
                    ->values();
                $rows = $this->buildLedgerRows($semCharges, $semPayments);
                $isPrevious = (string) $enrollment->status === 'transferred';
                $isAdvance = (string) $enrollment->status === StudentAdvanceEnrollmentService::STATUS_ADVANCE;
                $baseLabel = $semesterNoByEnrollment[$eid] ?? '—';
                if ($isAdvance) {
                    $baseLabel .= ' (advance billing)';
                } elseif ($isPrevious) {
                    $baseLabel .= ' (previous semester)';
                }
                $ledgerSections[] = [
                    'enrollment' => $enrollment,
                    'label' => $baseLabel,
                    'class_line' => $this->classLineForEnrollment($enrollment),
                    'rows' => $rows,
                    'is_previous_semester' => $isPrevious,
                    'is_advance_semester' => $isAdvance,
                    'full_waiver_note' => $this->fullWaiverLedgerNoteForEnrollment($enrollment, $rows),
                ];
            }

            $orphanCharges = $chargesByEnrollment->get(0, collect());
            $orphanPayments = $paymentsActive
                ->map(function (FeePayment $payment): ?FeePayment {
                    $allocations = $payment->allocations;
                    if ($allocations->isEmpty()) {
                        return $payment->enrollment_id === null || (int) $payment->enrollment_id === 0 ? $payment : null;
                    }

                    $matching = $allocations->filter(function ($alloc): bool {
                        return (int) ($alloc->charge?->enrollment_id ?? 0) === 0;
                    })->values();

                    if ($matching->isEmpty()) {
                        return null;
                    }

                    $copy = clone $payment;
                    $copy->setRelation('allocations', $matching);

                    return $copy;
                })
                ->filter()
                ->values();
            $orphanLedger = $this->buildLedgerRows($orphanCharges, $orphanPayments);
        }

        $headerEnrollment = $student->currentEnrollment ?? $student->enrollments->first();
        $headerRoll = $headerEnrollment?->roll_no;
        $packageYear = $headerEnrollment?->batch?->academicYear?->title ?? '—';
        $headerSemester = $headerEnrollment ? $this->headerSemesterLabelForEnrollment($headerEnrollment) : '—';
        $packageDetailsRows = $this->packageDetailsRowsForStudent($student, $charges);

        $hasSemesterLedgerRows = collect($ledgerSections)->contains(fn ($s) => count($s['rows'] ?? []) > 0);
        $hasOrphanLedgerRows = count($orphanLedger) > 0;
        $showSemesterWiseLedger = $ledgerSections !== [];

        return [
            'student' => $student,
            'totals' => $totals,
            'ledgerSections' => $ledgerSections,
            'orphanLedger' => $orphanLedger,
            'showSemesterWiseLedger' => $showSemesterWiseLedger,
            'headerRoll' => $headerRoll,
            'headerSemester' => $headerSemester,
            'packageYear' => $packageYear,
            'packageDetailsRows' => $packageDetailsRows,
            'hasSemesterLedgerRows' => $hasSemesterLedgerRows,
            'hasOrphanLedgerRows' => $hasOrphanLedgerRows,
            'allow_fund_charge_actions' => $allowFundChargeActions,
        ];
    }

    private function studentNeedsAdmissionFundSync(Student $student, StudentBatchEnrollment $enrollment): bool
    {
        $fundRows = $student->admission_fund_rows ?? [];
        if (! is_array($fundRows) || $fundRows === []) {
            return false;
        }

        return ! FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->where('source', 'fund')
            ->exists();
    }

    /**
     * @return list<array{semester: string, total_fee: ?float, concession: ?float, final_fee: ?float}>
     */
    private function packageDetailsRowsForStudent(Student $student, ?Collection $prefetchedCharges = null): array
    {
        $student->loadMissing([
            'currentEnrollment',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id'),
        ]);

        $semesterLabels = $this->semesterNoLabelsByEnrollmentForStudent($student);

        $currentEnrollmentId = (int) ($student->currentEnrollment?->id ?? 0);

        $rows = [];
        foreach ($student->enrollments as $enrollment) {
            $enrollmentId = (int) $enrollment->id;
            $isCurrentEnrollment = $currentEnrollmentId > 0 && $enrollmentId === $currentEnrollmentId;
            $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($enrollment, prefetchedCharges: $prefetchedCharges);

            if ($cohort !== null) {
                $summary = $cohort['summary'];
                $gross = isset($summary['gross']) && $summary['gross'] !== null ? (float) $summary['gross'] : null;
                $discount = isset($summary['discount']) && $summary['discount'] !== null ? (float) $summary['discount'] : null;
                $postedFinal = isset($summary['final']) && $summary['final'] !== null ? (float) $summary['final'] : null;
                $installmentTotal = round((float) $cohort['charges']->sum(
                    fn (FeeCharge $charge): float => (float) $charge->amount
                ), 2);
                $rows[] = [
                    'semester' => $semesterLabels[$enrollmentId] ?? '—',
                    'total_fee' => $gross,
                    'concession' => $this->resolvePackageConcessionAmount($gross, $discount, $postedFinal, $installmentTotal),
                    'final_fee' => $this->resolvePackageFinalFeeAmount($gross, $discount, $postedFinal, $installmentTotal),
                ];

                continue;
            }

            $tuition = $this->packageTuitionDisplayForEnrollment($student, $enrollment, $isCurrentEnrollment);
            $rows[] = [
                'semester' => $semesterLabels[$enrollmentId] ?? '—',
                'total_fee' => $tuition['gross'],
                'concession' => $tuition['concession'],
                'final_fee' => $tuition['final'],
            ];
        }

        return $rows;
    }

    /**
     * Values for one semester row in the fee ledger "Package details" footer: prefer posted tuition cohort,
     * then admission snapshot on the student, then raw installment charge meta.
     *
     * @return array{gross: ?float, concession: ?float, final: ?float}
     */
    private function packageTuitionDisplayForEnrollment(Student $student, ?StudentBatchEnrollment $enrollment, bool $useAdmissionSnapshot = false): array
    {
        if ($enrollment !== null) {
            $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($enrollment);
            if ($cohort !== null) {
                $summary = $cohort['summary'];
                $gross = isset($summary['gross']) && $summary['gross'] !== null ? (float) $summary['gross'] : null;
                $postedDiscount = isset($summary['discount']) && $summary['discount'] !== null ? (float) $summary['discount'] : null;
                $postedFinal = isset($summary['final']) && $summary['final'] !== null ? (float) $summary['final'] : null;
                $installmentTotal = round((float) $cohort['charges']->sum(
                    fn (FeeCharge $charge): float => (float) $charge->amount
                ), 2);

                return [
                    'gross' => $gross,
                    'concession' => $this->resolvePackageConcessionAmount($gross, $postedDiscount, $postedFinal, $installmentTotal),
                    'final' => $this->resolvePackageFinalFeeAmount($gross, $postedDiscount, $postedFinal, $installmentTotal),
                ];
            }
        }

        $gross = $student->admission_tuition_total !== null ? (float) $student->admission_tuition_total : null;
        $conc = $student->admission_concession_amount !== null ? (float) $student->admission_concession_amount : 0.0;
        $final = $student->admission_final_fee !== null ? (float) $student->admission_final_fee : null;

        if ($gross === null && $final !== null) {
            $gross = $final + $conc;
        }
        if ($final === null && $gross !== null) {
            $final = max(0.0, $gross - $conc);
        }

        $hasMeaningfulAdmissionSnapshot = ($gross !== null && $gross > 0)
            || ($final !== null && $final > 0)
            || ($conc > 0 && ($gross !== null || $final !== null));

        if ($useAdmissionSnapshot && $hasMeaningfulAdmissionSnapshot) {
            return [
                'gross' => $gross,
                'concession' => $conc > 0 ? $conc : null,
                'final' => $final,
            ];
        }

        if ($enrollment === null) {
            return ['gross' => null, 'concession' => null, 'final' => null];
        }

        $rows = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($q): void {
                $q->where('source', 'semester_installment')
                    ->orWhere('source', 'admission_installment')
                    ->orWhere('source', 'semester_fee')
                    ->orWhere('source', 'monthly_tuition')
                    ->orWhere('source', 'manual_batch_generate');
            })
            ->whereNull('fee_fund_id')
            ->orderBy('id')
            ->get(['meta', 'amount']);

        if ($rows->isEmpty()) {
            return ['gross' => null, 'concession' => null, 'final' => null];
        }

        $first = $rows->first();
        $meta = is_array($first->meta) ? $first->meta : [];

        $gCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
        $dCents = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : null;
        $fCents = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null;

        if ($gCents === null && $dCents === null && $fCents === null) {
            $sumInstallments = (float) $rows->sum('amount');
            $gSnap = MoneyAmount::parseToCents(trim((string) ($student->admission_tuition_total ?? '')));
            $dSnap = MoneyAmount::parseToCents(trim((string) ($student->admission_concession_amount ?? ''))) ?? 0;
            $fSnap = MoneyAmount::parseToCents(trim((string) ($student->admission_final_fee ?? '')));
            if ($gSnap === null && $fSnap !== null) {
                $gSnap = $fSnap + $dSnap;
            }
            if ($fSnap === null && $gSnap !== null) {
                $fSnap = max(0, $gSnap - $dSnap);
            }
            if ($useAdmissionSnapshot && ($gSnap !== null || $fSnap !== null)) {
                return [
                    'gross' => $gSnap !== null ? (float) MoneyAmount::centsToDecimal($gSnap) : null,
                    'concession' => $dSnap > 0 ? (float) MoneyAmount::centsToDecimal($dSnap) : null,
                    'final' => $fSnap !== null ? (float) MoneyAmount::centsToDecimal($fSnap) : ($sumInstallments > 0 ? $sumInstallments : null),
                ];
            }

            return [
                'gross' => null,
                'concession' => null,
                'final' => $sumInstallments > 0 ? $sumInstallments : null,
            ];
        }

        $grossOut = $gCents !== null && $gCents >= 0 ? (float) MoneyAmount::centsToDecimal($gCents) : null;
        $discOut = $dCents !== null && $dCents >= 0 ? (float) MoneyAmount::centsToDecimal($dCents) : null;
        $finalOut = $fCents !== null && $fCents >= 0 ? (float) MoneyAmount::centsToDecimal($fCents) : null;

        if ($grossOut === null && $finalOut !== null) {
            $grossOut = $finalOut + (float) ($discOut ?? 0.0);
        }
        if ($finalOut === null && $grossOut !== null) {
            $finalOut = max(0.0, $grossOut - (float) ($discOut ?? 0.0));
        }

        $sumInstallments = (float) $rows->sum('amount');

        return [
            'gross' => $grossOut,
            'concession' => $this->resolvePackageConcessionAmount($grossOut, $discOut, $finalOut, $sumInstallments > 0 ? $sumInstallments : 0.0),
            'final' => $this->resolvePackageFinalFeeAmount($grossOut, $discOut, $finalOut, $sumInstallments > 0 ? $sumInstallments : 0.0),
        ];
    }

    private function resolvePackageConcessionAmount(
        ?float $gross,
        ?float $discount,
        ?float $postedFinal,
        ?float $installmentTotal = null,
    ): ?float {
        $grossCents = $gross !== null ? MoneyAmount::parseToCents((string) $gross) : null;
        $discountCents = $discount !== null && $discount > 0 ? MoneyAmount::parseToCents((string) $discount) : null;
        $postedFinalCents = $postedFinal !== null ? MoneyAmount::parseToCents((string) $postedFinal) : null;
        $installmentTotalCents = $installmentTotal !== null && $installmentTotal > 0
            ? MoneyAmount::parseToCents((string) $installmentTotal)
            : null;

        if (
            $discountCents !== null
            && $discountCents > 0
            && $postedFinalCents !== null
            && $installmentTotalCents !== null
            && $installmentTotalCents >= $postedFinalCents - 100
        ) {
            return (float) MoneyAmount::centsToDecimal($discountCents);
        }

        $effectiveFinal = $this->resolvePackageFinalFeeAmount($gross, $discount, $postedFinal, $installmentTotal);

        if ($grossCents !== null && $effectiveFinal !== null) {
            $effectiveFinalCents = MoneyAmount::parseToCents((string) $effectiveFinal);
            if ($effectiveFinalCents !== null && $grossCents > $effectiveFinalCents) {
                $derivedCents = $grossCents - $effectiveFinalCents;

                return (float) MoneyAmount::centsToDecimal($derivedCents);
            }
        }

        if ($discountCents !== null && $discountCents > 0) {
            return (float) MoneyAmount::centsToDecimal($discountCents);
        }

        return null;
    }

    private function resolvePackageFinalFeeAmount(
        ?float $gross,
        ?float $discount,
        ?float $postedFinal,
        ?float $installmentTotal = null,
    ): ?float {
        $postedFinalCents = $postedFinal !== null ? MoneyAmount::parseToCents((string) $postedFinal) : null;
        $installmentTotalCents = $installmentTotal !== null && $installmentTotal > 0
            ? MoneyAmount::parseToCents((string) $installmentTotal)
            : null;

        if ($installmentTotalCents !== null && $installmentTotalCents > 0) {
            if ($postedFinalCents !== null && $installmentTotalCents < $postedFinalCents - 100) {
                return (float) MoneyAmount::centsToDecimal($installmentTotalCents);
            }

            if ($postedFinalCents !== null && $installmentTotalCents >= $postedFinalCents - 100) {
                return (float) MoneyAmount::centsToDecimal($postedFinalCents);
            }

            if ($discount !== null && $discount > 0 && $gross !== null) {
                $grossCents = MoneyAmount::parseToCents((string) $gross);
                if ($grossCents !== null && $installmentTotalCents === $grossCents) {
                    return $postedFinal !== null
                        ? round($postedFinal, 2)
                        : max(0.0, round($gross - $discount, 2));
                }
            }

            return (float) MoneyAmount::centsToDecimal($installmentTotalCents);
        }

        if ($postedFinal !== null) {
            return round($postedFinal, 2);
        }

        if ($gross !== null && $discount !== null && $gross >= $discount) {
            return max(0.0, round($gross - $discount, 2));
        }

        return null;
    }

    /**
     * One row per charge (due), then one row per receipt allocation (applied to a specific installment/charge).
     * Running balance = prior + due_amount − received_amount.
     *
     * @param  Collection<int, FeeCharge>  $charges
     * @param  Collection<int, FeePayment>  $payments
     * @return list<array{kind: string, sort: float, date: ?CarbonInterface, line_type: string, description: string, installment: string, receipt: ?string, payment_id: ?int, charge_id: ?int, due_amount: float, received_amount: float, balance: float, display_due: ?float}>
     */
    private function buildLedgerRows(Collection $charges, Collection $payments): array
    {
        $rows = [];

        foreach ($charges as $charge) {
            if ($this->isFineChargeSource((string) $charge->source)) {
                continue;
            }

            $date = $charge->due_on;
            $rows[] = [
                'kind' => 'charge',
                'sort' => (float) (($date?->timestamp ?? 0) * 1_000_000 + $charge->id),
                'date' => $date,
                'line_type' => $this->ledgerLineTypeFromCharge($charge),
                'description' => FeeChargeLabel::tuitionInstallmentShortLabel($charge)
                    ?? $this->presentChargeTitle((string) $charge->title),
                'installment' => $this->installmentLabelFromCharge($charge),
                'receipt' => null,
                'payment_id' => null,
                'charge_id' => (int) $charge->id,
                'due_amount' => (float) $charge->amount,
                'charge_paid_amount' => (float) $charge->paid_amount,
                'charge_remaining' => max(0.0, round((float) $charge->amount - (float) $charge->paid_amount, 2)),
                'received_amount' => 0.0,
            ];
        }

        foreach ($payments as $payment) {
            $paidTs = $payment->paid_on?->timestamp ?? 0;
            if ($payment->allocations->isEmpty()) {
                $rows[] = [
                    'kind' => 'receipt_unallocated',
                    'sort' => (float) ($paidTs * 1_000_000 + 900_000 + $payment->id * 100),
                    'date' => $payment->paid_on,
                    'line_type' => 'Receipt',
                    'description' => 'Receipt (not allocated to fee charges)',
                    'installment' => '—',
                    'receipt' => $payment->receipt_no,
                    'payment_id' => $payment->id,
                    'charge_id' => null,
                    'due_amount' => 0.0,
                    'received_amount' => (float) $payment->amount,
                ];

                continue;
            }

            foreach ($payment->allocations as $alloc) {
                $charge = $alloc->charge;
                $isFineReceipt = $charge !== null && $this->isFineChargeSource((string) $charge->source);
                $rows[] = [
                    'kind' => 'receipt_line',
                    'sort' => (float) ($paidTs * 1_000_000 + 900_000 + $payment->id * 100 + $alloc->id),
                    'date' => $payment->paid_on,
                    'line_type' => $charge ? $this->ledgerLineTypeFromCharge($charge) : '—',
                    'description' => $charge
                        ? (FeeChargeLabel::tuitionInstallmentShortLabel($charge)
                            ?? $this->presentChargeTitle((string) $charge->title))
                        : 'Charge #'.$alloc->charge_id,
                    'installment' => $charge ? $this->installmentLabelFromCharge($charge) : '—',
                    'receipt' => $payment->receipt_no,
                    'payment_id' => $payment->id,
                    'charge_id' => (int) $alloc->charge_id,
                    'due_amount' => 0.0,
                    'received_amount' => (float) $alloc->amount,
                    'balance_neutral' => $isFineReceipt,
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        $running = 0.0;
        foreach ($rows as &$row) {
            $debit = (float) ($row['due_amount'] ?? 0);
            $credit = (float) ($row['received_amount'] ?? 0);
            if ($row['balance_neutral'] ?? false) {
                $debit = 0.0;
                $credit = 0.0;
            }
            $running += $debit - $credit;
            $row['balance'] = $running;
        }
        unset($row);

        /** @var array<int, float> $remainingByCharge */
        $remainingByCharge = [];
        foreach ($rows as &$row) {
            if ($row['kind'] === 'charge' && isset($row['charge_id'])) {
                $cid = (int) $row['charge_id'];
                $billed = (float) $row['due_amount'];
                $remainingByCharge[$cid] = round($billed, 2);
                $row['display_due'] = $remainingByCharge[$cid];
            } elseif ($row['kind'] === 'receipt_line' && isset($row['charge_id'])) {
                if (($row['line_type'] ?? '') === 'Fine') {
                    $row['display_due'] = null;
                } else {
                    $cid = (int) $row['charge_id'];
                    if (! array_key_exists($cid, $remainingByCharge)) {
                        $remainingByCharge[$cid] = 0.0;
                    }
                    $remainingByCharge[$cid] = round($remainingByCharge[$cid] - (float) $row['received_amount'], 2);
                    $row['display_due'] = max(0.0, $remainingByCharge[$cid]);
                }
            } else {
                $row['display_due'] = null;
            }
        }
        unset($row);

        return $rows;
    }

    private function ledgerLineTypeFromCharge(FeeCharge $charge): string
    {
        $src = (string) $charge->source;
        if ($this->isFineChargeSource($src)) {
            return 'Fine';
        }
        if ($charge->fee_fund_id !== null || str_contains($src, 'fund')) {
            return 'Fund';
        }
        if (str_contains($src, 'semester_installment') || str_contains($src, 'installment') || $this->installmentLabelFromCharge($charge) !== '—') {
            return 'Semester installment';
        }

        return 'Semester fee';
    }

    private function isFineChargeSource(string $source): bool
    {
        return $source === 'fine';
    }

    /**
     * Hide aggregate semester fee rows when installment rows are present.
     *
     * @param  Collection<int, FeeCharge>  $charges
     * @return Collection<int, FeeCharge>
     */
    private function visibleLedgerCharges(Collection $charges): Collection
    {
        return $charges
            ->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0)
            ->flatMap(function (Collection $group): Collection {
                $hasInstallments = $group->contains(fn (FeeCharge $c): bool => $this->isInstallmentChargeSource((string) $c->source));
                $filtered = $hasInstallments
                    ? $group->reject(fn (FeeCharge $c): bool => $this->isAggregateSemesterChargeSource((string) $c->source))
                    : $group;

                return $filtered->reject(fn (FeeCharge $c): bool => $this->isZeroAmountInstallmentCharge($c));
            })
            ->values();
    }

    private function isZeroAmountInstallmentCharge(FeeCharge $charge): bool
    {
        if (! $this->isInstallmentChargeSource((string) $charge->source)) {
            return false;
        }

        return (float) $charge->amount <= 0 && (float) $charge->paid_amount <= 0;
    }

    private function fullWaiverLedgerNoteForEnrollment(StudentBatchEnrollment $enrollment, array $rows): ?string
    {
        if ($rows !== []) {
            return null;
        }

        $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($enrollment);
        if ($cohort === null) {
            return null;
        }

        $summary = $cohort['summary'];
        $final = isset($summary['final']) && $summary['final'] !== null ? (float) $summary['final'] : null;
        if ($final !== null && $final > 0) {
            return null;
        }

        $gross = isset($summary['gross']) && $summary['gross'] !== null ? (float) $summary['gross'] : null;
        if ($gross === null || $gross <= 0) {
            return 'Semester tuition recorded with no amount due.';
        }

        return 'Semester tuition assessed at '.MoneyAmount::formatMoneyDisplay($gross).' with 100% concession — nothing due on installments.';
    }

    private function isAggregateSemesterChargeSource(string $source): bool
    {
        return in_array($source, ['monthly_tuition', 'semester_fee'], true);
    }

    private function isInstallmentChargeSource(string $source): bool
    {
        return str_contains($source, 'installment') || $source === 'semester_installment';
    }

    private function presentChargeTitle(string $title): string
    {
        return FeeChargeLabel::displayTitle($title);
    }

    private function installmentLabelFromCharge(FeeCharge $charge): string
    {
        $short = FeeChargeLabel::tuitionInstallmentShortLabel($charge);
        if ($short !== null) {
            return $short;
        }
        $meta = $charge->meta;
        if (is_array($meta) && ! empty($meta['installment'])) {
            return (string) $meta['installment'];
        }
        if (is_array($meta) && ! empty($meta['installment_label'])) {
            return (string) $meta['installment_label'];
        }
        $title = $charge->title ?? '';
        if (preg_match('/\d+(?:st|nd|rd|th)\s+installment/i', $title, $m)) {
            return $m[0];
        }
        if (preg_match('/installment\s*\d+/i', $title, $m)) {
            return $m[0];
        }

        return '—';
    }

    /**
     * @return array{
     *     enrollment_id: int,
     *     heading: string,
     *     is_previous_semester: bool,
     *     total_tuition: float,
     *     funds: list<array{name: string, amount: float}>,
     *     total_funds: float,
     *     total_paid: float,
     *     total_receivable: float,
     *     balance: float,
     *     has_charges: bool,
     * }|null
     */
    private function currentEnrollmentFeeSummaryForStudent(Student $student): ?array
    {
        $student->loadMissing('currentEnrollment');
        $enrollmentId = (int) ($student->currentEnrollment?->id ?? 0);
        if ($enrollmentId === 0) {
            return null;
        }

        foreach ($this->buildPortalFeeLedgerSummaries($student) as $summary) {
            if ((int) ($summary['enrollment_id'] ?? 0) === $enrollmentId) {
                return $summary;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function postedTuitionSummariesForCurrentEnrollment(Student $student): array
    {
        $summaries = PostedSemesterTuitionSummary::forStudent($student);
        $student->loadMissing('currentEnrollment');
        $enrollmentId = (int) ($student->currentEnrollment?->id ?? 0);
        if ($enrollmentId === 0) {
            return $summaries;
        }

        $forCurrent = array_values(array_filter(
            $summaries,
            static fn (array $block): bool => (int) ($block['enrollment_id'] ?? 0) === $enrollmentId
        ));

        return $forCurrent !== [] ? $forCurrent : $summaries;
    }

    /**
     * Fee package defaults for the edit wizard from the current semester ledger (same source as student profile).
     *
     * @return array{
     *     tuition: string,
     *     concession: string,
     *     installments: list<string>,
     *     fundRows: list<array{fee_fund_id: string, amount: string}>,
     *     semesterHeading: string,
     *     concessionPct: ?float,
     * }|null
     */
    private function editFeeDefaultsFromCurrentSemester(Student $student): ?array
    {
        $student->loadMissing('currentEnrollment');
        $enrollment = $student->currentEnrollment;
        if ($enrollment === null) {
            return null;
        }

        $tuition = '';
        $concession = '';
        $installments = ['', '', ''];
        $concessionPct = null;

        $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($enrollment);
        if ($cohort !== null) {
            $summary = $cohort['summary'];
            $gross = isset($summary['gross']) && $summary['gross'] !== null ? (float) $summary['gross'] : null;
            $postedDiscount = isset($summary['discount']) && $summary['discount'] !== null ? (float) $summary['discount'] : null;
            $postedFinal = isset($summary['final']) && $summary['final'] !== null ? (float) $summary['final'] : null;
            $installmentTotal = round((float) $cohort['charges']->sum(
                fn (FeeCharge $charge): float => (float) $charge->amount
            ), 2);

            $discount = $this->resolvePackageConcessionAmount($gross, $postedDiscount, $postedFinal, $installmentTotal) ?? 0.0;
            if ($discount <= 0 && $student->admission_concession_amount !== null && (float) $student->admission_concession_amount > 0) {
                $discount = (float) $student->admission_concession_amount;
            }

            if ($gross !== null) {
                $tuition = MoneyAmount::formatMoneyInput($gross);
            } elseif ($postedFinal !== null) {
                $tuition = MoneyAmount::formatMoneyInput($postedFinal + $discount);
            }

            if ($discount > 0) {
                $concession = MoneyAmount::formatMoneyInput($discount);
            }

            if (isset($summary['concession_pct']) && $summary['concession_pct'] !== null && (float) $summary['concession_pct'] > 0) {
                $concessionPct = (float) $summary['concession_pct'];
            } elseif ($gross !== null && $gross > 0 && $discount > 0) {
                $concessionPct = round(100 * $discount / $gross, 2);
            }

            foreach ($cohort['charges']->values() as $index => $charge) {
                if ($index >= 3) {
                    break;
                }
                $installments[$index] = MoneyAmount::formatMoneyInput((float) $charge->amount);
            }
        }

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->with('fund')
            ->orderBy('id')
            ->get();
        $charges = $this->visibleLedgerCharges($charges);
        $fundRows = $charges
            ->filter(fn (FeeCharge $charge): bool => $this->isFundCharge($charge))
            ->map(fn (FeeCharge $charge): array => [
                'fee_fund_id' => $charge->fee_fund_id !== null ? (string) $charge->fee_fund_id : '',
                'amount' => MoneyAmount::formatMoneyInput((float) $charge->amount),
            ])
            ->values()
            ->all();

        $hasTuition = $tuition !== '' || collect($installments)->contains(fn (string $amount): bool => $amount !== '');
        if (! $hasTuition && $fundRows === []) {
            return null;
        }

        if ($fundRows === []) {
            $fundRows = [['fee_fund_id' => '', 'amount' => '']];
        }

        return [
            'tuition' => $tuition,
            'concession' => $concession,
            'installments' => $installments,
            'fundRows' => $fundRows,
            'semesterHeading' => $this->portalLedgerHeadingForEnrollment($enrollment),
            'concessionPct' => $concessionPct,
        ];
    }

    private function buildPortalFeeLedgerSummaries(Student $student): array
    {
        $student->load([
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with(['batch.academicLevel', 'batch.academicYear']),
        ]);

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->with(['fund'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();
        $charges = $this->visibleLedgerCharges($charges);
        $chargesByEnrollment = $charges->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0);

        $summaries = [];
        foreach ($student->enrollments as $enrollment) {
            $semCharges = $chargesByEnrollment->get($enrollment->id, collect());
            $summaries[] = $this->portalLedgerSummaryForEnrollment($enrollment, $semCharges);
        }

        $orphanCharges = $chargesByEnrollment->get(0, collect());
        if ($orphanCharges->isNotEmpty()) {
            $summaries[] = $this->portalLedgerSummaryForOrphans($orphanCharges);
        }

        return $summaries;
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return array{
     *     enrollment_id: int,
     *     heading: string,
     *     is_previous_semester: bool,
     *     total_tuition: float,
     *     funds: list<array{name: string, amount: float}>,
     *     total_funds: float,
     *     total_paid: float,
     *     total_receivable: float,
     *     balance: float,
     *     has_charges: bool,
     * }
     */
    private function portalLedgerSummaryForEnrollment(StudentBatchEnrollment $enrollment, Collection $charges): array
    {
        $summary = $this->portalLedgerSummaryFromCharges($charges);
        $summary['enrollment_id'] = (int) $enrollment->id;
        $summary['heading'] = $this->portalLedgerHeadingForEnrollment($enrollment);
        $summary['is_previous_semester'] = (string) $enrollment->status === 'transferred';

        return $summary;
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return array{
     *     enrollment_id: int,
     *     heading: string,
     *     is_previous_semester: bool,
     *     total_tuition: float,
     *     funds: list<array{name: string, amount: float}>,
     *     total_funds: float,
     *     total_paid: float,
     *     total_receivable: float,
     *     balance: float,
     *     has_charges: bool,
     * }
     */
    private function portalLedgerSummaryForOrphans(Collection $charges): array
    {
        $summary = $this->portalLedgerSummaryFromCharges($charges);
        $summary['enrollment_id'] = 0;
        $summary['heading'] = 'Other / not linked to a semester';
        $summary['is_previous_semester'] = false;

        return $summary;
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return array{
     *     enrollment_id: int,
     *     heading: string,
     *     is_previous_semester: bool,
     *     total_tuition: float,
     *     funds: list<array{name: string, amount: float}>,
     *     total_funds: float,
     *     total_paid: float,
     *     total_receivable: float,
     *     balance: float,
     *     has_charges: bool,
     * }
     */
    private function portalLedgerSummaryFromCharges(Collection $charges): array
    {
        $tuitionCharges = $charges->reject(fn (FeeCharge $c): bool => $this->isFundCharge($c));
        $fundCharges = $charges->filter(fn (FeeCharge $c): bool => $this->isFundCharge($c));

        $totalTuition = round((float) $tuitionCharges->sum('amount'), 2);
        $funds = $fundCharges
            ->map(fn (FeeCharge $c): array => [
                'name' => $this->fundLabelForCharge($c),
                'amount' => (float) $c->amount,
            ])
            ->values()
            ->all();
        $totalFunds = round((float) $fundCharges->sum('amount'), 2);
        $totalReceivable = round($totalTuition + $totalFunds, 2);
        $totalPaid = round((float) $charges->sum('paid_amount'), 2);

        return [
            'enrollment_id' => 0,
            'heading' => '',
            'is_previous_semester' => false,
            'total_tuition' => $totalTuition,
            'funds' => $funds,
            'total_funds' => $totalFunds,
            'total_paid' => $totalPaid,
            'total_receivable' => $totalReceivable,
            'balance' => round($totalReceivable - $totalPaid, 2),
            'has_charges' => $charges->isNotEmpty(),
        ];
    }

    private function portalLedgerHeadingForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        return $enrollment->batch?->displayLabel() ?? 'Semester #'.$enrollment->id;
    }

    private function isFundCharge(FeeCharge $charge): bool
    {
        $src = (string) $charge->source;

        return $charge->fee_fund_id !== null || str_contains($src, 'fund');
    }

    private function fundLabelForCharge(FeeCharge $charge): string
    {
        $name = trim((string) ($charge->fund?->name ?? $charge->title ?? ''));

        return $name !== '' ? $name : 'Fund';
    }

    private function classLineForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        return $enrollment->batch?->displayLabel() ?? '—';
    }

    private function semesterLabelForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        if ($enrollment->batch === null) {
            return 'Semester #'.$enrollment->id;
        }

        return $enrollment->batch->displayLabel();
    }

    private function headerSemesterLabelForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        return $enrollment->batch?->displayLabel() ?? '—';
    }

    /**
     * @param  list<int>  $onlyEnrollmentIds
     * @return array<int, string>
     */
    private function semesterNoLabelsByEnrollmentForStudent(Student $student, array $onlyEnrollmentIds = []): array
    {
        $ids = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->when($onlyEnrollmentIds !== [], fn ($q) => $q->whereIn('id', $onlyEnrollmentIds))
            ->orderBy('enrolled_on')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($onlyEnrollmentIds !== []) {
            $known = array_flip($ids);
            foreach ($onlyEnrollmentIds as $eid) {
                $eid = (int) $eid;
                if (! isset($known[$eid])) {
                    $ids[] = $eid;
                }
            }
        }

        $labels = [];
        foreach ($ids as $index => $enrollmentId) {
            $labels[(int) $enrollmentId] = SemesterLabel::enrollmentSequenceLabel($index + 1);
        }

        return $labels;
    }

    public function edit(Student $student): View
    {
        $student->load([
            'currentEnrollment.batch.academicLevel',
            'previousEducations',
        ]);

        $this->hydrateAdmissionSnapshotFromCurrentSemesterLedger($student);
        $student->refresh();

        $batches = Batch::forDropdown((int) $student->institute_id);

        $editFeeDefaults = $this->editFeeDefaultsFromCurrentSemester($student);

        $referencedFundIds = collect($editFeeDefaults['fundRows'] ?? [])
            ->pluck('fee_fund_id')
            ->merge(collect($student->admission_fund_rows ?? [])->pluck('fee_fund_id'))
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $feeFunds = FeeFund::query()
            ->where('institute_id', $student->institute_id)
            ->where(function ($query) use ($referencedFundIds): void {
                $query->where('is_active', true);
                if ($referencedFundIds->isNotEmpty()) {
                    $query->orWhereIn('id', $referencedFundIds);
                }
            })
            ->orderBy('name')
            ->get();

        return view('lms.students.edit', compact(
            'student',
            'batches',
            'feeFunds',
            'editFeeDefaults',
        ));
    }

    private function admissionSnapshotIsEmpty(Student $student): bool
    {
        $tuition = $student->admission_tuition_total !== null ? (float) $student->admission_tuition_total : 0.0;
        $final = $student->admission_final_fee !== null ? (float) $student->admission_final_fee : 0.0;
        $concession = $student->admission_concession_amount !== null ? (float) $student->admission_concession_amount : 0.0;
        $hasInstallments = is_array($student->admission_installments)
            && collect($student->admission_installments)->contains(
                fn ($row): bool => is_array($row) && MoneyAmount::parseToCents($row['amount'] ?? '') > 0
            );

        return $tuition <= 0 && $final <= 0 && $concession <= 0 && ! $hasInstallments;
    }

    /**
     * When fees were posted on the ledger only (bulk generate / transfer), copy them into the student admission snapshot once.
     */
    private function hydrateAdmissionSnapshotFromCurrentSemesterLedger(Student $student): void
    {
        if (! $this->admissionSnapshotIsEmpty($student)) {
            return;
        }

        $defaults = $this->editFeeDefaultsFromCurrentSemester($student);
        if ($defaults === null) {
            return;
        }

        $tuitionCents = MoneyAmount::parseToCents($defaults['tuition'] ?? '');
        $concessionCents = MoneyAmount::parseToCents($defaults['concession'] ?? '') ?? 0;
        $finalCents = $tuitionCents !== null
            ? max(0, $tuitionCents - $concessionCents)
            : null;

        $installmentRows = [];
        foreach ($defaults['installments'] as $index => $amount) {
            $cents = MoneyAmount::parseToCents($amount);
            if ($cents === null || $cents <= 0) {
                continue;
            }
            $installmentRows[] = [
                'label' => 'Semester installment '.($index + 1),
                'due' => '',
                'amount' => MoneyAmount::centsToDecimal($cents),
            ];
        }

        if ($installmentRows === [] && $finalCents !== null && $finalCents > 0) {
            $installmentRows = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWay(
                (float) MoneyAmount::centsToDecimal($finalCents)
            ) ?? [];
        }

        $fundRows = StudentAdmissionFeeSnapshot::normalizeFundRows($defaults['fundRows'] ?? null);

        $student->update([
            'admission_tuition_total' => $tuitionCents !== null ? MoneyAmount::centsToDecimal($tuitionCents) : null,
            'admission_concession_amount' => $concessionCents > 0 ? MoneyAmount::centsToDecimal($concessionCents) : 0,
            'admission_final_fee' => $finalCents !== null ? MoneyAmount::centsToDecimal($finalCents) : null,
            'admission_installments' => $installmentRows !== [] ? $installmentRows : null,
            'admission_fund_rows' => $fundRows,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $saveStep = $request->filled('save_step') ? $request->integer('save_step') : null;
        $isStepSave = $saveStep !== null && $saveStep >= 1 && $saveStep <= 4;

        $prevEducation = $request->input('prev_education');
        if (is_array($prevEducation)) {
            foreach ($prevEducation as $i => $row) {
                if (! is_array($row)) {
                    continue;
                }
                if (($row['year'] ?? '') === '') {
                    $prevEducation[$i]['year'] = null;
                }
                if (($row['completion_status'] ?? '') === '') {
                    $prevEducation[$i]['completion_status'] = null;
                }
            }
            $request->merge(['prev_education' => $prevEducation]);
        }

        if ($request->has('roll_no')) {
            $request->merge([
                'roll_no' => StudentRoll::normalize((string) $request->input('roll_no', '')),
            ]);
        }
        $this->mergeContactPhoneInputs($request);

        $student->load('currentEnrollment');
        $enrollment = $student->currentEnrollment;

        $hasActiveBatches = Batch::query()
            ->where('institute_id', $student->institute_id)
            ->where('is_active', true)
            ->exists();

        $rules = [
            'save_step' => ['nullable', 'integer', 'min:1', 'max:4'],
            'admission_no' => ['nullable', 'string', 'max:64'],
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'string', 'in:male,female,other,unspecified'],
            'date_of_birth' => ['nullable', 'date'],
            'cnic' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            ...$this->contactPhoneValidationRules(),
            'address' => ['nullable', 'string', 'max:2000'],
            'reference_note' => ['nullable', 'string', 'max:512'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'tuition_preview' => ['nullable', 'numeric', 'min:0'],
            'concession_preview' => ['nullable', 'numeric', 'min:0'],
            'final_fee_preview' => ['nullable', 'numeric', 'min:0'],
            'installment_preview' => ['nullable', 'array'],
            'installment_preview.*.amount' => ['nullable', 'numeric', 'min:0'],
            'fund_rows' => ['nullable', 'array'],
            'fund_rows.*.fee_fund_id' => [
                'nullable',
                'integer',
                Rule::exists('fee_funds', 'id')->where(fn ($q) => $q->where('institute_id', $student->institute_id)),
            ],
            'fund_rows.*.label' => ['nullable', 'string', 'max:128'],
            'fund_rows.*.amount' => ['nullable', 'numeric', 'min:0'],
            'prev_education' => ['nullable', 'array'],
            'prev_education.*.institute_name' => ['nullable', 'string', 'max:255'],
            'prev_education.*.degree' => ['nullable', 'string', 'max:255'],
            'prev_education.*.completion_status' => ['nullable', 'string', Rule::in(array_keys(StudentPreviousEducation::examTypeOptions()))],
            'prev_education.*.year' => ['nullable', 'string', 'max:32'],
            'prev_education.*.grade_or_marks' => ['nullable', 'string', 'max:64'],
            'prev_education.*.roll_no' => ['nullable', 'string', 'max:64'],
            'prev_education.*.reg_no' => ['nullable', 'string', 'max:64'],
            'prev_education.*.keep_certificate_path' => ['nullable', 'string', 'max:512'],
            'prev_education.*.certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg', 'max:4096'],
            'admission_confirm' => [$isStepSave ? 'nullable' : 'accepted'],
        ];

        if ($hasActiveBatches) {
            $batchId = $request->integer('batch_id');
            $excludeEnrollmentId = $enrollment?->id;
            $rules['batch_id'] = [
                'required',
                'integer',
                Rule::exists('batches', 'id')->where(fn ($q) => $q->where('institute_id', $student->institute_id)),
            ];
            $rules['roll_no'] = [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail) use ($student, $batchId, $excludeEnrollmentId): void {
                    $batch = Batch::query()
                        ->where('institute_id', $student->institute_id)
                        ->whereKey($batchId)
                        ->first();
                    if (! is_string($value) || $value === '' || $batch === null) {
                        return;
                    }
                    if (StudentRoll::isActiveRollTakenInInstitute($value, (int) $batch->institute_id, $excludeEnrollmentId)) {
                        $fail('This roll number is already assigned to another active student in your institute.');
                    }
                },
            ];
            $rules['enrolled_on'] = ['required', 'date'];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $student, $enrollment, $hasActiveBatches, $request): void {
            $picturePath = $student->picture_path;
            if ($request->hasFile('photo')) {
                if ($student->picture_path) {
                    StoredPublicPath::delete($student->picture_path);
                }
                $picturePath = StoredPublicPath::store($request->file('photo'), 'students/photos');
            }

            $fee = $this->buildAdmissionFeePayload($validated);

            $student->update([
                'admission_no' => $validated['admission_no'] ?? null,
                'full_name' => $validated['full_name'],
                'father_name' => $validated['father_name'],
                'email' => $validated['email'] ?? null,
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'student_mobile' => $validated['student_mobile'] ?? null,
                'parent_mobile' => $validated['parent_mobile'] ?? null,
                'address' => $validated['address'] ?? null,
                'reference_note' => $validated['reference_note'] ?? null,
                'picture_path' => $picturePath,
                'admission_tuition_total' => $fee['tuitionTotal'],
                'admission_concession_amount' => $fee['concession'],
                'admission_final_fee' => $fee['finalFee'],
                'admission_fund_rows' => $fee['fundRows'],
                'admission_installments' => $fee['installments'],
            ]);

            if ($hasActiveBatches && isset($validated['batch_id'], $validated['roll_no'], $validated['enrolled_on'])) {
                if ($enrollment !== null) {
                    $enrollment->update([
                        'batch_id' => (int) $validated['batch_id'],
                        'roll_no' => $validated['roll_no'],
                        'enrolled_on' => $validated['enrolled_on'],
                    ]);
                } else {
                    StudentBatchEnrollment::query()->create([
                        'student_id' => $student->id,
                        'batch_id' => (int) $validated['batch_id'],
                        'roll_no' => $validated['roll_no'],
                        'enrolled_on' => $validated['enrolled_on'],
                        'status' => 'active',
                        'left_on' => null,
                    ]);
                }
            }

            $this->syncPreviousEducations($student, $request, (array) ($validated['prev_education'] ?? []));
        });

        $student->refresh()->load('currentEnrollment');
        if ($student->currentEnrollment !== null) {
            $this->admissionFeeCharges->syncAdmissionCharges(
                $student,
                $student->currentEnrollment,
                fundsOnly: false,
                upsertExisting: true,
            );
        }

        if ($isStepSave) {
            return redirect()
                ->route('students.edit', ['student' => $student, 'step' => $saveStep])
                ->with('status', 'Saved. You can continue with the remaining steps or leave and come back later.');
        }

        return redirect()
            ->route('students.show', $student)
            ->with('status', 'Student details updated.');
    }

    public function checkRollDuplicate(Request $request): JsonResponse
    {
        $batchId = $request->integer('batch_id');
        $norm = StudentRoll::normalize((string) $request->query('roll_no', ''));
        $excludeEnrollmentId = $request->filled('enrollment_id') ? $request->integer('enrollment_id') : null;

        if ($norm === '' || ! $batchId) {
            return response()->json(['duplicate' => false, 'message' => null]);
        }

        $instituteId = (int) $this->defaultInstitute()->id;
        $batch = Batch::query()->where('institute_id', $instituteId)->whereKey($batchId)->first();
        if ($batch === null) {
            return response()->json(['duplicate' => false, 'message' => null]);
        }

        if (StudentRoll::isActiveRollTakenInInstitute($norm, $instituteId, $excludeEnrollmentId)) {
            return response()->json([
                'duplicate' => true,
                'message' => 'This roll number is already assigned to another active student in your institute.',
            ]);
        }

        return response()->json(['duplicate' => false, 'message' => null]);
    }

    /**
     * @return array{tuitionTotal: ?float, concession: float, finalFee: ?float, fundRows: ?array<int, array{fee_fund_id: ?int, label: string, amount: string}>, installments: ?array<int, array{label: string, due: string, amount: string}>}
     */
    private function buildAdmissionFeePayload(array $validated): array
    {
        $tuitionTotal = StudentAdmissionFeeSnapshot::tuitionFromValidated('tuition_preview', $validated);
        $concession = StudentAdmissionFeeSnapshot::tuitionFromValidated('concession_preview', $validated) ?? 0.0;
        $finalFee = StudentAdmissionFeeSnapshot::tuitionFromValidated('final_fee_preview', $validated);
        if ($finalFee === null && $tuitionTotal !== null) {
            $finalFee = max(0.0, $tuitionTotal - $concession);
        }
        if ($tuitionTotal === null && $finalFee !== null) {
            $tuitionTotal = $finalFee + $concession;
        }
        $fundRows = StudentAdmissionFeeSnapshot::normalizeFundRows($validated['fund_rows'] ?? null);
        $installments = StudentAdmissionFeeSnapshot::normalizeInstallmentPreview(
            $validated['installment_preview'] ?? null,
            $finalFee,
        );
        if ($finalFee !== null && $finalFee > 0 && $installments === null) {
            $installments = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWay($finalFee);
        }

        return [
            'tuitionTotal' => $tuitionTotal,
            'concession' => $concession,
            'finalFee' => $finalFee,
            'fundRows' => $fundRows,
            'installments' => $installments,
        ];
    }

    private function assertStudentBelongsToDefaultInstitute(Student $student): void
    {
        abort_unless((int) $student->institute_id === (int) $this->defaultInstitute()->id, 404);
    }

    public function deactivate(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student): void {
            $student->update(['is_active' => false]);

            StudentBatchEnrollment::query()
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->whereNull('left_on')
                ->update([
                    'status' => 'withdrawn',
                    'left_on' => now()->toDateString(),
                ]);
        });

        return redirect()
            ->route('students.show', $student)
            ->with('status', 'Student deactivated and removed from active class enrollment.');
    }

    public function activate(Student $student): RedirectResponse
    {
        $student->update(['is_active' => true]);

        return redirect()
            ->route('students.show', $student)
            ->with('status', 'Student reactivated. Use batch transfer or admission if they need a class placement.');
    }

    public function purge(Request $request, Student $student): RedirectResponse
    {
        $this->assertStudentBelongsToDefaultInstitute($student);

        if ($student->is_active) {
            return back()->withErrors([
                'purge_confirm' => 'Deactivate the student before permanent delete.',
            ]);
        }

        $validated = $request->validate([
            'purge_confirm' => ['required', 'string'],
            'delete_portal_user' => ['nullable', 'boolean'],
        ]);

        if (trim($validated['purge_confirm']) !== trim($student->full_name)) {
            return back()
                ->withErrors(['purge_confirm' => 'Type the student full name exactly as shown to confirm.'])
                ->withInput();
        }

        $this->studentPermanentDelete->purge(
            $student,
            (bool) ($validated['delete_portal_user'] ?? false),
        );

        $redirectRoute = match ($request->input('_return')) {
            'accounts' => route('students.accounts.index', StudentRosterFilter::requestFilterParams($request)),
            'index' => route('students.index', array_filter(array_merge(
                StudentRosterFilter::requestFilterParams($request),
                ['status' => $request->input('status', 'inactive')],
            ))),
            default => route('students.index'),
        };

        return redirect()
            ->to($redirectRoute)
            ->with('status', 'Student and all related fee, enrollment, and portal data were permanently removed.');
    }

    /**
     * @param  array<int, mixed>  $rows
     */
    private function syncPreviousEducations(Student $student, Request $request, array $rows): void
    {
        $keptCertificatePaths = collect($rows)
            ->filter(fn ($row): bool => is_array($row) && filled($row['keep_certificate_path'] ?? null))
            ->map(fn (array $row): string => (string) $row['keep_certificate_path'])
            ->values()
            ->all();

        foreach ($student->previousEducations as $existing) {
            if (
                filled($existing->certificate_path)
                && ! in_array($existing->certificate_path, $keptCertificatePaths, true)
            ) {
                StoredPublicPath::delete($existing->certificate_path);
            }
        }
        $student->previousEducations()->delete();

        foreach ($rows as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            $school = trim((string) ($row['institute_name'] ?? ''));
            if ($school === '') {
                continue;
            }

            $certificatePath = null;
            if ($request->hasFile("prev_education.$idx.certificate")) {
                $certificatePath = StoredPublicPath::store(
                    $request->file("prev_education.$idx.certificate"),
                    'students/education-certificates',
                );
            } elseif (filled($row['keep_certificate_path'] ?? null)) {
                $certificatePath = (string) $row['keep_certificate_path'];
            }

            $student->previousEducations()->create([
                'degree' => $row['degree'] ?? null,
                'institute_name' => $school,
                'completion_status' => filled($row['completion_status'] ?? null)
                    ? (string) $row['completion_status']
                    : null,
                'year' => filled($row['year'] ?? null) ? trim((string) $row['year']) : null,
                'grade_or_marks' => $row['grade_or_marks'] ?? null,
                'roll_no' => $row['roll_no'] ?? null,
                'reg_no' => $row['reg_no'] ?? null,
                'certificate_path' => $certificatePath,
            ]);
        }
    }

    private function mergeContactPhoneInputs(Request $request): void
    {
        if ($request->has('student_mobiles')) {
            $request->merge([
                'student_mobile' => StudentContactPhones::store($request->input('student_mobiles')),
            ]);
        }

        if ($request->has('parent_mobiles')) {
            $request->merge([
                'parent_mobile' => StudentContactPhones::store($request->input('parent_mobiles')),
            ]);
        }
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    private function contactPhoneValidationRules(): array
    {
        return [
            'student_mobiles' => ['nullable', 'array', 'max:10'],
            'student_mobiles.*.number' => ['nullable', 'string', 'max:32'],
            'parent_mobiles' => ['nullable', 'array', 'max:10'],
            'parent_mobiles.*.number' => ['nullable', 'string', 'max:32'],
            'student_mobile' => ['nullable', 'string', 'max:512'],
            'parent_mobile' => ['nullable', 'string', 'max:512'],
        ];
    }
}
