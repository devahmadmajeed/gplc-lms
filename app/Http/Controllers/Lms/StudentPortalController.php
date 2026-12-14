<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceEntry;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\CourseOutlineAttachment;
use App\Models\CourseOutlineModule;
use App\Models\ExamMark;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\AttendanceMonthlySheetService;
use App\Services\ChallanBrowserPdfService;
use App\Services\ChallanPrintService;
use App\Services\ImportantStudyMaterialLinkService;
use App\Services\ResultCardService;
use App\Services\SessionalMarksheetService;
use App\Services\StudentAcademicHistoryService;
use App\Services\StudentNotificationService;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use App\Support\LmsDocumentUpload;
use App\Support\PortalCredentials;
use App\Support\SessionalMarksheetWeights;
use App\Support\StoredPublicPath;
use App\Support\StudentPortalProfileAcademicInfo;
use App\Support\StudentRoll;
use App\Support\StudentRollPassword;
use App\Support\StudentVisibleTeachingContent;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPortalController extends Controller
{
    public function __construct(
        private ChallanPrintService $challanPrint,
        private ChallanBrowserPdfService $challanBrowserPdf,
        private ImportantStudyMaterialLinkService $materialLink,
    ) {}

    public function dashboard(): View
    {
        $ctx = $this->studentContext();

        return view('lms.portal.student-dashboard', $ctx);
    }

    public function courses(): View
    {
        $ctx = $this->studentContext();

        return view('lms.portal.student-courses', $ctx);
    }

    /** @deprecated Use courses() — kept for redirects */
    public function courseOutlines(): RedirectResponse
    {
        return redirect()->route('student.courses');
    }

    public function importantMaterialsIndex(): View
    {
        [$student, $batch] = $this->studentAndBatch();

        $subjectCards = ($student !== null && $batch !== null)
            ? $this->importantMaterialsSubjectCards((int) $batch->id)
            : collect();

        return view('lms.portal.important-materials-index', [
            'student' => $student,
            'batch' => $batch,
            'subjectCards' => $subjectCards,
        ]);
    }

    public function importantMaterialsShow(Subject $subject): RedirectResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        $this->abortUnlessEnrolled((int) $batch->id, (int) $subject->id);

        return redirect()
            ->route('student.important-materials.index')
            ->withFragment('subject-material-'.$subject->id);
    }

    public function downloadImportantMaterial(ImportantStudyMaterialAttachment $attachment): StreamedResponse
    {
        abort_unless($this->studentCanAccessMaterialAttachment($attachment), 404);

        return $this->downloadStoredFile($attachment->file_path, $attachment->displayName());
    }

    public function downloadCourseFile(CourseOutlineAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing('outline');
        abort_if($attachment->outline === null, 404);
        abort_unless($this->studentCanAccessOutline($attachment->outline), 404);

        return $this->downloadStoredFile($attachment->file_path, $attachment->displayName());
    }

    public function downloadCourseBook(CourseOutline $outline): StreamedResponse
    {
        abort_unless($this->studentCanAccessOutline($outline), 404);
        abort_unless(filled($outline->book_pdf_path), 404);

        $name = filled($outline->book_title) ? (string) $outline->book_title : 'Course outline';

        return $this->downloadStoredFile($outline->book_pdf_path, $name);
    }

    public function downloadAssignmentFile(Assignment $assignment): StreamedResponse
    {
        $this->abortUnlessStudentTask($assignment);
        abort_unless(filled($assignment->pdf_path), 404);

        return $this->downloadStoredFile($assignment->pdf_path, (string) $assignment->title);
    }

    public function downloadAssignmentSubmission(Assignment $assignment): StreamedResponse
    {
        [$student] = $this->abortUnlessStudentTask($assignment);
        $submission = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();
        abort_if($submission === null || ! filled($submission->file_path), 404);

        return $this->downloadStoredFile($submission->file_path, (string) $assignment->title.' submission');
    }

    public function downloadQuizFile(Quiz $quiz): StreamedResponse
    {
        $this->abortUnlessStudentTask($quiz);
        abort_if($quiz->usesLinkResource(), 404);
        abort_unless(filled($quiz->pdf_path), 404);

        return $this->downloadStoredFile($quiz->pdf_path, (string) $quiz->title);
    }

    public function downloadQuizSubmission(Quiz $quiz): StreamedResponse
    {
        [$student] = $this->abortUnlessStudentTask($quiz);
        $submission = QuizSubmission::query()
            ->where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();
        abort_if($submission === null || ! filled($submission->file_path), 404);

        return $this->downloadStoredFile($submission->file_path, (string) $quiz->title.' submission');
    }

    public function courseShow(Subject $subject): View
    {
        [$student, $batch] = $this->studentAndBatch();

        abort_if($student === null || $batch === null, 404);

        $this->abortUnlessEnrolled((int) $batch->id, (int) $subject->id);

        $outlineRows = CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id, 'teacher_user_id'))
            ->with(['subject', 'topics.modules', 'attachments', 'teacher'])
            ->orderBy('id')
            ->get();

        $outlines = $outlineRows
            ->map(function (CourseOutline $row): CourseOutline {
                $content = $row->contentOutline();
                $content->loadMissing(['subject', 'topics.modules', 'attachments', 'teacher']);

                return $content;
            })
            ->unique(fn (CourseOutline $outline) => (int) $outline->id)
            ->values();

        $outline = $outlines->first();
        $outlineFiles = $outlines
            ->filter(fn (CourseOutline $o) => $o->hasOutlineFiles())
            ->flatMap(fn (CourseOutline $o) => $o->attachments)
            ->values();
        $outlineFilesVisible = $outlineFiles->isNotEmpty()
            || $outlines->contains(fn (CourseOutline $o) => filled($o->book_pdf_path));

        $assignments = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->with('subject')
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->get();

        $quizzes = Quiz::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->with('subject')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $assignmentSubmissions = AssignmentSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy(fn (AssignmentSubmission $s) => (int) $s->assignment_id);

        $quizSubmissions = QuizSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->keyBy(fn (QuizSubmission $s) => (int) $s->quiz_id);

        return view('lms.portal.student-course-show', [
            'student' => $student,
            'batch' => $batch,
            'subject' => $subject,
            'outline' => $outline,
            'outlines' => $outlines,
            'outlineFiles' => $outlineFiles,
            'outlineFilesVisible' => $outlineFilesVisible,
            'assignments' => $assignments,
            'quizzes' => $quizzes,
            'assignmentSubmissions' => $assignmentSubmissions,
            'quizSubmissions' => $quizSubmissions,
        ]);
    }

    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);

        abort_unless((int) $assignment->batch_id === (int) $batch->id, 404);
        abort_unless($assignment->student_id === null || (int) $assignment->student_id === (int) $student->id, 404);
        abort_unless(
            Assignment::query()
                ->whereKey($assignment->id)
                ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
                ->exists(),
            404
        );

        if ($assignment->subject_id !== null) {
            $this->abortUnlessEnrolled((int) $batch->id, (int) $assignment->subject_id);
        }

        $request->validate($this->pdfSubmissionValidationRules(), $this->pdfSubmissionValidationMessages());

        if (! $assignment->canStudentSubmit($student)) {
            return $this->submissionRedirectFailed(
                $assignment->subject_id,
                'submission_file',
                'Submissions are closed for this assignment. Contact your teacher if you need late access.',
                $request,
                'assignment'
            );
        }

        $path = StoredPublicPath::store($request->file('submission_file'), 'submissions/assignments');

        $existing = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing !== null && $existing->file_path) {
            StoredPublicPath::delete($existing->file_path);
        }

        $due = $assignment->effectiveDueAt();
        $isLate = $due !== null && now()->greaterThan($due);

        AssignmentSubmission::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            [
                'file_path' => $path,
                'submitted_at' => now(),
                'is_late' => $isLate,
                'marks' => null,
                'teacher_note' => null,
            ]
        );

        return $this->afterAssignmentQuizSubmitRedirect($request, 'assignment', $assignment->subject_id)
            ->with('status', 'Assignment submitted.');
    }

    public function submitQuiz(Request $request, Quiz $quiz): RedirectResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);

        abort_unless((int) $quiz->batch_id === (int) $batch->id, 404);
        abort_unless($quiz->student_id === null || (int) $quiz->student_id === (int) $student->id, 404);
        abort_unless(
            Quiz::query()
                ->whereKey($quiz->id)
                ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
                ->exists(),
            404
        );

        if ($quiz->subject_id !== null) {
            $this->abortUnlessEnrolled((int) $batch->id, (int) $quiz->subject_id);
        }

        $request->validate($this->pdfSubmissionValidationRules(), $this->pdfSubmissionValidationMessages());

        if (! $quiz->canStudentSubmit($student)) {
            return $this->submissionRedirectFailed(
                $quiz->subject_id,
                'submission_file',
                'Uploads are closed for this quiz. Contact your teacher if you need an extension.',
                $request,
                'quiz'
            );
        }

        $path = StoredPublicPath::store($request->file('submission_file'), 'submissions/quizzes');

        $existing = QuizSubmission::query()
            ->where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing !== null && $existing->file_path) {
            StoredPublicPath::delete($existing->file_path);
        }

        QuizSubmission::query()->updateOrCreate(
            ['quiz_id' => $quiz->id, 'student_id' => $student->id],
            [
                'file_path' => $path,
                'submitted_at' => now(),
                'marks' => null,
                'grade_label' => null,
                'teacher_note' => null,
            ]
        );

        return $this->afterAssignmentQuizSubmitRedirect($request, 'quiz', $quiz->subject_id)
            ->with('status', 'Quiz submission uploaded.');
    }

    public function attendance(Request $request): View
    {
        [$student, $batch] = $this->studentAndBatch();

        $monthValue = (string) $request->input('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $monthValue)) {
            $monthValue = now()->format('Y-m');
        }

        if ($student === null || $batch === null) {
            return view('lms.portal.student-attendance', [
                'student' => $student,
                'batch' => null,
                'sheet' => null,
                'monthValue' => $monthValue,
                'classLabel' => null,
            ]);
        }

        $batch->loadMissing(['academicLevel', 'academicYear']);
        [$year, $month] = array_map('intval', explode('-', $monthValue, 2));

        $sheet = app(AttendanceMonthlySheetService::class)->buildStudentSubjectGrid(
            $batch,
            $year,
            $month,
            (int) $student->id,
        );

        return view('lms.portal.student-attendance', [
            'student' => $student,
            'batch' => $batch,
            'sheet' => $sheet,
            'monthValue' => $monthValue,
            'classLabel' => $batch->displayLabel(),
        ]);
    }

    public function profile(): View
    {
        $user = Auth::user();
        $student = Student::query()
            ->with([
                'institute',
                'currentEnrollment.batch.academicLevel',
                'currentEnrollment.batch.academicYear',
                'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with([
                    'batch.academicLevel',
                    'batch.academicYear',
                ]),
                'previousEducations',
            ])
            ->where('user_id', (int) Auth::id())
            ->first();

        return view('lms.portal.student-profile', [
            'student' => $student,
            'user' => $user,
            'enrollment' => $student?->currentEnrollment,
            'batch' => $student?->currentEnrollment?->batch,
            'academicInfo' => $student !== null
                ? StudentPortalProfileAcademicInfo::forStudent($student)
                : null,
        ]);
    }

    public function editPassword(): View
    {
        abort_unless(Auth::user()?->isStudent(), 403);

        return view('lms.portal.student-change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isStudent(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        if (StudentRollPassword::matchesRoll($user, $data['password'])) {
            return back()->withErrors(['password' => 'Choose a password that is not your roll number.']);
        }

        PortalCredentials::savePassword($user, $data['password']);

        return redirect()
            ->route('student.change-password')
            ->with('status', 'Your password has been updated.');
    }

    public function editPasswordSetup(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user?->isStudent(), 403);

        if (! StudentRollPassword::mustChange($user)) {
            return redirect()->route('student.dashboard');
        }

        $student = Student::query()->where('user_id', $user->id)->first();

        return view('lms.portal.student-password-setup', [
            'hasDateOfBirth' => $student?->date_of_birth !== null,
        ]);
    }

    public function updatePasswordSetup(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isStudent(), 403);

        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());

        if (! StudentRollPassword::mustChange($user)) {
            return redirect()->route('student.dashboard');
        }

        $student = Student::query()->where('user_id', $user->id)->first();
        if ($student === null || $student->date_of_birth === null) {
            return back()->withErrors([
                'date_of_birth' => 'Your date of birth is not on file. Ask the institute office to add it before you can set a password.',
            ]);
        }

        $data = $request->validate([
            'date_of_birth' => ['required', 'date'],
            'password' => ['required', 'string', 'min:4', 'max:255', 'confirmed'],
        ]);

        $entered = Carbon::parse($data['date_of_birth'])->toDateString();
        if ($entered !== $student->date_of_birth->toDateString()) {
            return back()
                ->withErrors(['date_of_birth' => 'Date of birth does not match our records.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        if (StudentRollPassword::matchesRoll($user, $data['password'])) {
            return back()
                ->withErrors(['password' => 'Choose a password that is not your roll number.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        PortalCredentials::savePassword($user, $data['password']);
        $request->attributes->remove('student_roll_password.'.$user->id);

        return redirect()
            ->route('student.dashboard')
            ->with('status', 'Your password has been updated. You can use the LMS now.')
            ->with('student_show_login_alerts', true);
    }

    public function notifications(Request $request): View
    {
        $student = $this->authenticatedStudent();

        if ($student === null) {
            return view('lms.portal.student-notifications', [
                'student' => null,
                'notifications' => null,
            ]);
        }

        $notifications = app(StudentNotificationService::class)->paginatedFeed(
            $student,
            max(1, (int) $request->integer('page', 1)),
        );

        return view('lms.portal.student-notifications', [
            'student' => $student,
            'notifications' => $notifications,
        ]);
    }

    public function feeLedger(): View
    {
        $student = Student::query()
            ->where('user_id', (int) Auth::id())
            ->first();

        if ($student === null) {
            return view('lms.portal.student-fee-ledger', ['student' => null]);
        }

        return view(
            'lms.portal.student-fee-ledger',
            app(StudentController::class)->portalFeeLedgerData($student),
        );
    }

    public function challan(): View|RedirectResponse
    {
        $student = $this->authenticatedStudent();
        if ($student === null) {
            return view('lms.portal.student-challan', ['student' => null]);
        }

        $currentEnrollment = $this->resolveCurrentEnrollment($student);
        $dueDateSettings = $this->studentChallanDueDateSettings();

        return view('lms.portal.student-challan', [
            'student' => $student,
            'currentEnrollment' => $currentEnrollment,
            'currentEnrollmentLabel' => $currentEnrollment !== null
                ? $this->enrollmentChallanLabel($currentEnrollment)
                : null,
            'dueDateFixed' => $dueDateSettings['fixed'],
            'defaultDueOn' => $dueDateSettings['due_on'],
        ]);
    }

    public function challanPrint(Request $request): View|RedirectResponse
    {
        $payload = $this->buildStudentChallanPrintPayload($request);
        if ($payload instanceof RedirectResponse) {
            return $payload;
        }

        return view('lms.fees.challan-print', [
            'print' => $payload,
            'showToolbar' => true,
        ]);
    }

    public function challanDownload(Request $request): \Symfony\Component\HttpFoundation\Response|RedirectResponse
    {
        $payload = $this->buildStudentChallanPrintPayload($request);
        if ($payload instanceof RedirectResponse) {
            return $payload;
        }

        $roll = StudentRoll::displayOrNull($payload['enrollment']->roll_no)
            ?? ($payload['student']->admission_no ?? 'challan');
        $filename = 'challan-'.\Illuminate\Support\Str::slug((string) $roll).'.pdf';

        $logoDataUrl = CollegeLogoForPdf::base64DataUrl(InstituteBranding::challanSheetLogoAbsolutePath())
            ?: InstituteBranding::challanSheetLogoUrl();
        $stampDataUrl = CollegeLogoForPdf::base64DataUrl(InstituteBranding::challanSheetStampAbsolutePath())
            ?: InstituteBranding::challanSheetStampUrl();

        // Prefer Chrome so the file matches Print / the reference challan PDF.
        if ($this->challanBrowserPdf->isAvailable()) {
            try {
                $bytes = $this->challanBrowserPdf->render($payload);

                return response($bytes, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Same Blade template as Print (table layout), so DomPDF stays visually aligned.
        return Pdf::loadView('lms.fees.challan-print', [
            'print' => $payload,
            'showToolbar' => false,
            'forBrowserPdf' => true,
            'challanLogoDataUrl' => $logoDataUrl,
            'challanStampDataUrl' => $stampDataUrl,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('dpi', 96)
            ->download($filename);
    }

    /**
     * @return array{student: Student, enrollment: StudentBatchEnrollment, batch: Batch, challan_no: string, lines: list<array<string, mixed>>, total_amount: float|int, due_on: ?\Carbon\Carbon}|RedirectResponse
     */
    private function buildStudentChallanPrintPayload(Request $request): array|RedirectResponse
    {
        $student = $this->authenticatedStudent();
        abort_if($student === null, 403);

        $dueDateSettings = $this->studentChallanDueDateSettings();

        $data = $request->validate([
            'installment' => ['required', 'integer', 'in:1,2,3'],
            'due_on' => ['nullable', 'date'],
        ]);

        $enrollment = $this->resolveCurrentEnrollment($student);
        if ($enrollment === null) {
            return redirect()
                ->route('student.challan')
                ->withErrors(['challan' => 'No current semester enrollment is on file.']);
        }

        $batch = $enrollment->batch;
        abort_if($batch === null, 404);

        $lines = $this->challanPrint->studentAutoLines($student, $enrollment, (int) $data['installment']);
        $total = $this->challanPrint->totalForLines($lines);
        if ($total <= 0) {
            return redirect()
                ->route('student.challan')
                ->withErrors(['challan' => 'Nothing to print — no pending tuition or fund amounts for this selection.']);
        }

        if ($dueDateSettings['fixed']) {
            $dueOn = Carbon::parse($dueDateSettings['due_on'])->startOfDay();
        } else {
            $dueOn = filled($data['due_on'] ?? null)
                ? Carbon::parse($data['due_on'])->startOfDay()
                : null;
        }

        return [
            'student' => $student,
            'enrollment' => $enrollment,
            'batch' => $batch,
            'challan_no' => $this->challanPrint->challanNumberFromEnrollment($enrollment),
            'lines' => $lines,
            'total_amount' => $total,
            'due_on' => $dueOn,
        ];
    }

    public function assignments(): View
    {
        [$student, $batch] = $this->studentAndBatch();

        if ($student === null || $batch === null) {
            return view('lms.portal.student-assignments', [
                'student' => $student,
                'batch' => $batch,
                'assignments' => collect(),
                'assignmentSubmissions' => collect(),
                'assignmentGroups' => collect(),
            ]);
        }

        $assignments = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->with('subject')
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->get();

        $assignmentSubmissions = AssignmentSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy(fn (AssignmentSubmission $s) => (int) $s->assignment_id);

        $teacherBySubject = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->pluck('teacher_name', 'subject_id');

        $assignmentGroups = $assignments
            ->groupBy(fn (Assignment $a) => (int) ($a->subject_id ?? 0))
            ->map(function ($items, $subjectId) use ($teacherBySubject) {
                $subject = $items->first()->subject;
                $name = $subject?->name ?? 'General';

                return (object) [
                    'subject_id' => (int) $subjectId,
                    'subject_name' => $name,
                    'assigned_by' => $subjectId > 0 ? ($teacherBySubject->get($subjectId) ?: '—') : '—',
                    'assignments' => $items->values(),
                ];
            })
            ->sortBy('subject_name')
            ->values();

        return view('lms.portal.student-assignments', [
            'student' => $student,
            'batch' => $batch,
            'assignments' => $assignments,
            'assignmentSubmissions' => $assignmentSubmissions,
            'assignmentGroups' => $assignmentGroups,
        ]);
    }

    public function destroyAssignmentSubmission(Request $request, Assignment $assignment): RedirectResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);

        abort_unless((int) $assignment->batch_id === (int) $batch->id, 404);
        abort_unless($assignment->student_id === null || (int) $assignment->student_id === (int) $student->id, 404);

        if ($assignment->subject_id !== null) {
            $this->abortUnlessEnrolled((int) $batch->id, (int) $assignment->subject_id);
        }

        $submission = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        abort_if($submission === null, 404);
        abort_unless($assignment->studentCanDeleteSubmission($submission, $student), 403);

        if ($submission->file_path) {
            StoredPublicPath::delete($submission->file_path);
        }
        $submission->delete();

        return $this->afterAssignmentQuizSubmitRedirect($request, 'assignment', $assignment->subject_id)
            ->with('status', 'Submission removed.');
    }

    public function quizzes(): View
    {
        [$student, $batch] = $this->studentAndBatch();

        if ($student === null || $batch === null) {
            return view('lms.portal.student-quizzes', [
                'student' => $student,
                'batch' => $batch,
                'quizzes' => collect(),
                'quizSubmissions' => collect(),
                'quizGroups' => collect(),
            ]);
        }

        $quizzes = Quiz::query()
            ->where('batch_id', $batch->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->with('subject')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $quizSubmissions = QuizSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->keyBy(fn (QuizSubmission $s) => (int) $s->quiz_id);

        $teacherBySubject = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->pluck('teacher_name', 'subject_id');

        $quizGroups = $quizzes
            ->groupBy(fn (Quiz $q) => (int) ($q->subject_id ?? 0))
            ->map(function ($items, $subjectId) use ($teacherBySubject) {
                $subject = $items->first()->subject;
                $name = $subject?->name ?? 'General';

                return (object) [
                    'subject_id' => (int) $subjectId,
                    'subject_name' => $name,
                    'assigned_by' => $subjectId > 0 ? ($teacherBySubject->get($subjectId) ?: '—') : '—',
                    'quizzes' => $items->values(),
                ];
            })
            ->sortBy('subject_name')
            ->values();

        return view('lms.portal.student-quizzes', [
            'student' => $student,
            'batch' => $batch,
            'quizzes' => $quizzes,
            'quizSubmissions' => $quizSubmissions,
            'quizGroups' => $quizGroups,
        ]);
    }

    public function grades(): View
    {
        [$student, $batch] = $this->studentAndBatch();

        if ($student === null || $batch === null) {
            return view('lms.portal.student-grades', $this->emptyStudentGradesViewData($student, $batch));
        }

        return view('lms.portal.student-grades', $this->studentGradesViewData($student, $batch));
    }

    public function academicRecord(): View
    {
        $student = $this->authenticatedStudent();

        if ($student === null) {
            return view('lms.portal.student-academic-record', [
                'student' => null,
                'semesters' => [],
                'components' => SessionalMarksheetWeights::COMPONENTS,
            ]);
        }

        $record = app(SessionalMarksheetService::class)->buildStudentAcademicRecord($student);

        return view('lms.portal.student-academic-record', [
            'student' => $student,
            'semesters' => $record['semesters'],
            'components' => SessionalMarksheetWeights::COMPONENTS,
        ]);
    }

    public function archiveIndex(StudentAcademicHistoryService $history): View
    {
        $student = $this->authenticatedStudent();

        if ($student === null) {
            return view('lms.portal.archive.index', [
                'student' => null,
                'cards' => [],
            ]);
        }

        return view('lms.portal.archive.index', [
            'student' => $student,
            'cards' => $history->archiveIndexCards($student),
        ]);
    }

    public function archiveSemester(
        StudentBatchEnrollment $enrollment,
        StudentAcademicHistoryService $history,
    ): View {
        $student = $this->authenticatedStudent();
        abort_if($student === null, 404);
        $history->assertOwnedEnrollment($student, $enrollment);
        $history->assertArchivedEnrollment($enrollment);
        $enrollment->loadMissing(['batch.academicLevel', 'batch.academicYear']);

        return view('lms.portal.archive.semester', [
            'student' => $student,
            'enrollment' => $enrollment,
            'batch' => $enrollment->batch,
            'brief' => $history->enrollmentBrief($student, $enrollment),
        ]);
    }

    public function archiveSubject(
        StudentBatchEnrollment $enrollment,
        Subject $subject,
        StudentAcademicHistoryService $history,
    ): View {
        $student = $this->authenticatedStudent();
        abort_if($student === null, 404);
        $history->assertOwnedEnrollment($student, $enrollment);
        $history->assertArchivedEnrollment($enrollment);
        $enrollment->loadMissing(['batch.academicLevel', 'batch.academicYear']);

        $archive = $history->subjectArchive($student, $enrollment, $subject);

        return view('lms.portal.archive.subject', [
            'student' => $student,
            'enrollment' => $enrollment,
            'batch' => $archive['batch'],
            'subject' => $archive['subject'],
            'assignments' => $archive['assignments'],
            'quizzes' => $archive['quizzes'],
            'materials' => $archive['materials'],
            'sessional' => $archive['sessional'],
        ]);
    }

    public function examResults(): View
    {
        $student = $this->authenticatedStudent();

        if ($student === null) {
            return view('lms.portal.student-exam-results', [
                'student' => null,
                'exams' => [],
            ]);
        }

        return view('lms.portal.student-exam-results', [
            'student' => $student,
            'exams' => app(ResultCardService::class)->buildExamResultsForStudent($student),
        ]);
    }

    public function gradesPrint(): View
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);

        $student->loadMissing('currentEnrollment');

        return view('lms.portal.student-grades-print', $this->studentGradesViewData($student, $batch));
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyStudentGradesViewData(?Student $student, $batch): array
    {
        return [
            'student' => $student,
            'batch' => $batch,
            'gradesBySubject' => collect(),
            'examMarks' => collect(),
            'instituteName' => filled(InstituteBranding::institute()?->brand_display_name)
                ? (string) InstituteBranding::institute()->brand_display_name
                : (InstituteBranding::institute()?->name ?? config('app.name')),
            'logoUrl' => InstituteBranding::headerLogoAssetUrl(),
            'rollDisplay' => '—',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function studentGradesViewData(Student $student, $batch): array
    {
        $batch->loadMissing(['academicLevel', 'academicYear']);

        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batch->id)
            ->orderBy('s.name')
            ->select(['s.id', 's.name'])
            ->get();

        $gradesBySubject = $subjects->map(function ($sub) use ($student, $batch) {
            $subjectId = (int) $sub->id;

            $assignmentSubs = AssignmentSubmission::query()
                ->where('student_id', $student->id)
                ->whereHas('assignment', fn ($q) => $q
                    ->where('batch_id', $batch->id)
                    ->where('subject_id', $subjectId))
                ->get()
                ->keyBy(fn (AssignmentSubmission $s) => (int) $s->assignment_id);

            $assignmentRows = Assignment::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subjectId)
                ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
                ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
                ->orderBy('title')
                ->get()
                ->map(fn (Assignment $assignment) => (object) [
                    'gradable' => $assignment,
                    'submission' => $assignmentSubs->get((int) $assignment->id),
                ])
                ->values();

            $quizSubs = QuizSubmission::query()
                ->where('student_id', $student->id)
                ->whereHas('quiz', fn ($q) => $q
                    ->where('batch_id', $batch->id)
                    ->where('subject_id', $subjectId))
                ->get()
                ->keyBy(fn (QuizSubmission $s) => (int) $s->quiz_id);

            $quizRows = Quiz::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subjectId)
                ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
                ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
                ->orderBy('title')
                ->get()
                ->map(fn (Quiz $quiz) => (object) [
                    'gradable' => $quiz,
                    'submission' => $quizSubs->get((int) $quiz->id),
                ])
                ->values();

            return (object) [
                'id' => $subjectId,
                'name' => $sub->name,
                'assignment_rows' => $assignmentRows,
                'quiz_rows' => $quizRows,
            ];
        });

        $examMarks = ExamMark::query()
            ->where('student_id', $student->id)
            ->whereHas('examSchedule', fn ($q) => $q->where('batch_id', $batch->id))
            ->with(['examSchedule.examType'])
            ->orderByDesc('id')
            ->get();

        $institute = InstituteBranding::institute();

        return [
            'student' => $student,
            'batch' => $batch,
            'gradesBySubject' => $gradesBySubject,
            'examMarks' => $examMarks,
            'instituteName' => filled($institute?->brand_display_name)
                ? (string) $institute->brand_display_name
                : ($institute?->name ?? config('app.name')),
            'logoUrl' => InstituteBranding::headerLogoAssetUrl(),
            'rollDisplay' => StudentRoll::display($student->rollNoForBatch((int) $batch->id)),
        ];
    }

    private function studentContext(): array
    {
        $student = Student::query()
            ->with(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear'])
            ->where('user_id', (int) Auth::id())
            ->first();

        if ($student === null || $student->currentEnrollment === null) {
            return [
                'student' => $student,
                'batch' => null,
                'subjects' => collect(),
                'outlines' => collect(),
                'attendanceByDate' => collect(),
                'attendancePercentage' => null,
                'assignmentCards' => collect(),
                'quizCards' => collect(),
                'dueBySubject' => collect(),
                'portalAnnouncements' => collect(),
                'recentMaterials' => collect(),
                'recentImportantMaterials' => collect(),
            ];
        }

        $batch = $student->currentEnrollment->batch;

        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batch->id)
            ->orderBy('s.name')
            ->select(['s.id', 's.name', 'bs.teacher_name'])
            ->get();

        $outlines = CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id, 'teacher_user_id'))
            ->with(['subject', 'topics.modules', 'attachments', 'teacher'])
            ->orderBy('id')
            ->get()
            ->map(function (CourseOutline $outline) {
                $content = $outline->contentOutline();
                $content->loadMissing(['subject', 'attachments', 'teacher']);

                return $content;
            })
            ->unique('id')
            ->values();

        $entries = AttendanceEntry::query()
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $q->where('batch_id', $batch->id))
            ->with('session')
            ->orderBy('id')
            ->get();

        $attendanceByDate = $entries
            ->sortBy(fn (AttendanceEntry $entry) => $entry->session?->session_on?->toDateString())
            ->mapWithKeys(fn (AttendanceEntry $entry) => [
                optional($entry->session->session_on)->toDateString() => $entry->status,
            ]);

        $presentCount = $entries->where('status', AttendanceEntry::PRESENT)->count();
        $attendancePercentage = $entries->count() > 0
            ? round(($presentCount / $entries->count()) * 100, 2)
            : 0.0;

        $assignmentCards = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where(function ($q) use ($student) {
                $q->whereNull('student_id')->orWhere('student_id', $student->id);
            })
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->whereNotNull('due_at')
            ->where('due_at', '>=', now())
            ->with('subject')
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        $quizCards = Quiz::query()
            ->where('batch_id', $batch->id)
            ->where(function ($q) use ($student) {
                $q->whereNull('student_id')->orWhere('student_id', $student->id);
            })
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->where('scheduled_at', '>=', now())
            ->with('subject')
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        $dueBySubject = $subjects->mapWithKeys(function ($subject) use ($assignmentCards, $quizCards) {
            $subjectId = (int) $subject->id;

            return [
                $subjectId => [
                    'assignment_next' => $assignmentCards->first(fn ($a) => (int) $a->subject_id === $subjectId),
                    'quiz_next' => $quizCards->first(fn ($q) => (int) $q->subject_id === $subjectId),
                    'assignment_count' => $assignmentCards->filter(fn ($a) => (int) $a->subject_id === $subjectId)->count(),
                    'quiz_count' => $quizCards->filter(fn ($q) => (int) $q->subject_id === $subjectId)->count(),
                ],
            ];
        });

        return [
            'student' => $student,
            'batch' => $batch,
            'subjects' => $subjects,
            'outlines' => $outlines,
            'attendanceByDate' => $attendanceByDate,
            'attendancePercentage' => $attendancePercentage,
            'assignmentCards' => $assignmentCards,
            'quizCards' => $quizCards,
            'dueBySubject' => $dueBySubject,
            'portalAnnouncements' => $this->portalAnnouncements($student, $batch),
            'recentMaterials' => $this->recentPortalMaterials((int) $batch->id),
            'recentImportantMaterials' => $this->recentImportantMaterials((int) $batch->id),
        ];
    }

    /** @return Collection<int, Announcement> */
    private function portalAnnouncements(Student $student, Model $batch): Collection
    {
        $now = now();

        return Announcement::query()
            ->where('institute_id', $student->institute_id)
            ->ofType(Announcement::TYPE_STUDENTS)
            ->visibleOnPortal($now)
            ->where(function ($q) use ($batch) {
                $q->whereDoesntHave('batches')
                    ->orWhereHas('batches', fn ($bq) => $bq->where('batches.id', (int) $batch->id));
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    /** @return Collection<int, object> */
    private function importantMaterialsSubjectCards(int $batchId): Collection
    {
        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batchId)
            ->orderBy('s.name')
            ->select(['s.id', 's.name', 'bs.teacher_name'])
            ->get();

        $batch = Batch::query()->find($batchId);
        if ($batch === null) {
            return collect();
        }

        return $subjects->map(function ($row) use ($batch) {
            $hubs = $this->materialLink->resolveHubsForBatchSubject($batch, (int) $row->id);

            return (object) [
                'subject' => Subject::query()->find($row->id) ?? new Subject(['id' => $row->id, 'name' => $row->name]),
                'hub' => $hubs->first(),
                'hubs' => $hubs,
            ];
        });
    }

    /** @return Collection<int, ImportantStudyMaterial> */
    private function recentImportantMaterials(int $batchId): Collection
    {
        return ImportantStudyMaterial::query()
            ->where('batch_id', $batchId)
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, $batchId, 'teacher_user_id'))
            ->with(['subject', 'attachments', 'sourceMaterial.attachments'])
            ->get()
            ->filter(fn (ImportantStudyMaterial $hub) => $hub->hasAttachments())
            ->sortByDesc(fn (ImportantStudyMaterial $hub) => $hub->contentMaterial()->updated_at)
            ->take(8)
            ->values();
    }

    /** @return Collection<int, CourseOutlineModule> */
    private function recentPortalMaterials(int $batchId): Collection
    {
        $canonicalOutlineIds = CourseOutline::query()
            ->where('batch_id', $batchId)
            ->tap(fn ($q) => StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, $batchId, 'teacher_user_id'))
            ->get()
            ->map(fn (CourseOutline $outline) => $outline->contentOutline()->id)
            ->unique()
            ->values()
            ->all();

        if ($canonicalOutlineIds === []) {
            return collect();
        }

        return CourseOutlineModule::query()
            ->whereHas('topic', fn ($q) => $q->whereIn('course_outline_id', $canonicalOutlineIds))
            ->where(function ($q) {
                $q->whereNotNull('pdf_path')
                    ->orWhereNotNull('pptx_path')
                    ->orWhereNotNull('video_url');
            })
            ->with(['topic.outline.subject'])
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();
    }

    private function authenticatedStudent(): ?Student
    {
        return Student::query()
            ->where('user_id', (int) Auth::id())
            ->first();
    }

    /**
     * @return array{fixed: bool, due_on: string}
     */
    private function studentChallanDueDateSettings(): array
    {
        $institute = InstituteBranding::institute();

        if ($institute !== null && $institute->studentChallanDueIsFixed()) {
            return [
                'fixed' => true,
                'due_on' => $institute->student_challan_fixed_due_on->toDateString(),
            ];
        }

        return [
            'fixed' => false,
            'due_on' => now()->addDays(14)->toDateString(),
        ];
    }

    private function resolveCurrentEnrollment(Student $student): ?StudentBatchEnrollment
    {
        $student->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
        ]);

        if ($student->currentEnrollment !== null) {
            return $student->currentEnrollment;
        }

        return $student->enrollments()
            ->where('status', 'active')
            ->whereNull('left_on')
            ->orderByDesc('id')
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->first()
            ?? $student->enrollments()
                ->orderByDesc('id')
                ->with(['batch.academicLevel', 'batch.academicYear'])
                ->first();
    }

    private function enrollmentChallanLabel(StudentBatchEnrollment $enrollment): string
    {
        $batch = $enrollment->batch;
        if ($batch === null) {
            return 'Enrollment #'.$enrollment->id;
        }
        $batch->loadMissing(['academicLevel', 'academicYear']);

        return $batch->displayLabel();
    }

    /**
     * @return array{0: Student, 1: Model}
     */
    private function abortUnlessStudentTask(Assignment|Quiz $task): array
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        abort_unless((int) $task->batch_id === (int) $batch->id, 404);
        abort_unless($task->student_id === null || (int) $task->student_id === (int) $student->id, 404);

        if ($task->subject_id !== null) {
            $this->abortUnlessEnrolled((int) $batch->id, (int) $task->subject_id);
        }

        return [$student, $batch];
    }

    private function studentCanAccessMaterialAttachment(ImportantStudyMaterialAttachment $attachment): bool
    {
        if (! filled($attachment->file_path)) {
            return false;
        }

        [$student, $batch] = $this->studentAndBatch();
        if ($student === null || $batch === null) {
            return false;
        }

        $attachment->loadMissing('material');
        $owner = $attachment->material;
        if ($owner === null) {
            return false;
        }

        $subjectId = (int) $owner->subject_id;
        if (! DB::table('batch_subjects')->where('batch_id', $batch->id)->where('subject_id', $subjectId)->exists()) {
            return false;
        }

        $hubs = $this->materialLink->resolveHubsForBatchSubject($batch, $subjectId);
        $ownerId = (int) $owner->id;

        return $hubs->contains(function (ImportantStudyMaterial $hub) use ($ownerId): bool {
            return (int) $hub->id === $ownerId || (int) $hub->contentMaterial()->id === $ownerId;
        });
    }

    private function studentCanAccessOutline(CourseOutline $outline): bool
    {
        [$student, $batch] = $this->studentAndBatch();
        if ($student === null || $batch === null) {
            return false;
        }

        $targetId = (int) $outline->id;
        $rows = CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $outline->subject_id)
            ->get();

        foreach ($rows as $row) {
            if ((int) $row->id === $targetId || (int) $row->contentOutline()->id === $targetId) {
                return true;
            }
        }

        return false;
    }

    private function downloadStoredFile(?string $storedPath, string $downloadName): StreamedResponse
    {
        $relative = StoredPublicPath::diskRelative($storedPath);
        abort_if($relative === null || $relative === '' || preg_match('#^https?://#i', $relative) === 1, 404);
        abort_unless(Storage::disk('public')->exists($relative), 404);

        return Storage::disk('public')->download($relative, $this->downloadFilename($downloadName, $relative));
    }

    private function downloadFilename(string $label, string $relativePath): string
    {
        $label = trim(str_replace(['/', '\\', "\0"], '-', $label));
        $label = $label !== '' ? $label : 'download';
        $extension = strtolower((string) pathinfo($relativePath, PATHINFO_EXTENSION));
        if ($extension !== '' && ! str_ends_with(strtolower($label), '.'.$extension)) {
            $label .= '.'.$extension;
        }

        return mb_substr($label, 0, 180);
    }

    /** @return array{0:?Student, 1:null|Model} */
    private function studentAndBatch(): array
    {
        $student = Student::query()
            ->with(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear'])
            ->where('user_id', (int) Auth::id())
            ->first();

        if ($student === null || $student->currentEnrollment === null) {
            return [$student, null];
        }

        return [$student, $student->currentEnrollment->batch];
    }

    private function abortUnlessEnrolled(int $batchId, int $subjectId): void
    {
        $exists = DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->exists();
        abort_unless($exists, 404);
    }

    private function afterAssignmentQuizSubmitRedirect(Request $request, string $kind, ?int $subjectId): RedirectResponse
    {
        $to = $request->input('return');
        if ($to === 'assignments' && $kind === 'assignment') {
            return redirect()->route('student.assignments');
        }
        if ($to === 'quizzes' && $kind === 'quiz') {
            return redirect()->route('student.quizzes');
        }
        if ($subjectId !== null) {
            return redirect()->route('student.courses.show', $subjectId);
        }

        return $kind === 'quiz'
            ? redirect()->route('student.quizzes')
            : redirect()->route('student.assignments');
    }

    /** @return array<string, mixed> */
    private function pdfSubmissionValidationRules(): array
    {
        return [
            'submission_file' => LmsDocumentUpload::rules(required: true),
        ];
    }

    /** @return array<string, string> */
    private function pdfSubmissionValidationMessages(): array
    {
        return [
            'submission_file.required' => 'Please choose a file to upload.',
            'submission_file.file' => 'The upload could not be read. Try again or select a different file.',
            'submission_file.mimes' => 'Accepted formats: PDF, DOCX, PPTX, or JPG.',
            'submission_file.max' => 'The file is larger than 12 MB. Use a smaller file and try again.',
        ];
    }

    private function submissionRedirectFailed(?int $subjectId, string $bag, string $message, Request $request, string $fallbackKind = 'assignment'): RedirectResponse
    {
        $to = $request->input('return');
        if ($to === 'assignments') {
            return redirect()->route('student.assignments')->withErrors([$bag => $message]);
        }
        if ($to === 'quizzes') {
            return redirect()->route('student.quizzes')->withErrors([$bag => $message]);
        }
        if ($subjectId !== null) {
            return redirect()->route('student.courses.show', $subjectId)->withErrors([$bag => $message]);
        }

        return $fallbackKind === 'quiz'
            ? redirect()->route('student.quizzes')->withErrors([$bag => $message])
            : redirect()->route('student.assignments')->withErrors([$bag => $message]);
    }
}
