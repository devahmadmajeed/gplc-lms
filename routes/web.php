<?php

use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Lms\AcademicLevelController;
use App\Http\Controllers\Lms\AcademicYearController;
use App\Http\Controllers\Lms\AccountingDailyCloseController;
use App\Http\Controllers\Lms\AccountingExpenseReportController;
use App\Http\Controllers\Lms\AdminAnnouncementController;
use App\Http\Controllers\Lms\AdminDashboardController;
use App\Http\Controllers\Lms\AdminProfileController;
use App\Http\Controllers\Lms\AssignmentRosterController;
use App\Http\Controllers\Lms\AttendanceSheetPrintController;
use App\Http\Controllers\Lms\BatchController;
use App\Http\Controllers\Lms\BatchSubjectController;
use App\Http\Controllers\Lms\ChallanSettingsController;
use App\Http\Controllers\Lms\CourseFeedbackAssignmentController;
use App\Http\Controllers\Lms\CourseFeedbackQuestionController;
use App\Http\Controllers\Lms\CourseFeedbackReportController;
use App\Http\Controllers\Lms\CourseOutlineController;
use App\Http\Controllers\Lms\EnquiryChallanController;
use App\Http\Controllers\Lms\EnquiryController;
use App\Http\Controllers\Lms\FeeController;
use App\Http\Controllers\Lms\InterviewSessionController;
use App\Http\Controllers\Lms\LibrarianController;
use App\Http\Controllers\Lms\OnlineClassController;
use App\Http\Controllers\Lms\Portal\LibraryCatalogController;
use App\Http\Controllers\Lms\QuizRosterController;
use App\Http\Controllers\Lms\SettingsBrandingController;
use App\Http\Controllers\Lms\SettingsStaffUserController;
use App\Http\Controllers\Lms\SettingsTutorialVideosController;
use App\Http\Controllers\Lms\StudentBulkSemesterTransferController;
use App\Http\Controllers\Lms\StudentController;
use App\Http\Controllers\Lms\StudentCourseFeedbackController;
use App\Http\Controllers\Lms\StudentPortalController;
use App\Http\Controllers\Lms\StudentSectionTransferController;
use App\Http\Controllers\Lms\StudentTransferController;
use App\Http\Controllers\Lms\SubjectController;
use App\Http\Controllers\Lms\TeacherController;
use App\Http\Controllers\Lms\TeacherPortalController;
use App\Http\Controllers\Lms\TimetableController;
use App\Http\Middleware\EnsureStaffRoutePermission;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('login');

Route::get('/student', fn () => redirect()->route('login', ['portal' => 'student']))->name('login.student');
Route::middleware('guest:student')->group(function () {
    Route::post('/student', [AdminLoginController::class, 'storeStudent'])->name('login.student.store');
});

Route::get('/staff', fn () => redirect()->route('login', ['portal' => 'teacher']))->name('login.teacher');
Route::middleware('guest:teacher')->group(function () {
    Route::post('/staff', [AdminLoginController::class, 'storeTeacher'])->name('login.teacher.store');
});

Route::get('/admin', fn () => redirect()->route('login'))->name('home');
Route::middleware('guest:admin')->group(function () {
    Route::post('/admin', [AdminLoginController::class, 'storeAdmin'])->name('login.store');
});

Route::redirect('/login', '/');
Route::redirect('/login/teacher', '/?portal=teacher');
Route::redirect('/login/student', '/?portal=student');

Route::post('/student/logout', [AdminLoginController::class, 'destroyStudent'])
    ->middleware('auth:student')
    ->name('logout.student');
Route::post('/staff/logout', [AdminLoginController::class, 'destroyTeacher'])
    ->middleware('auth:teacher')
    ->name('logout.teacher');
Route::post('/library/logout', [AdminLoginController::class, 'destroyLibrarian'])
    ->middleware('auth:librarian')
    ->name('logout.librarian');
Route::post('/admin/logout', [AdminLoginController::class, 'destroyAdmin'])
    ->middleware('auth:admin')
    ->name('logout');

$registerStaffAcademicRoutes = require __DIR__.'/staff-academic.php';

Route::middleware(['portal.enforce', 'auth:teacher', 'use.guard:teacher', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () use ($registerStaffAcademicRoutes) {
    Route::get('/dashboard', [TeacherPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [TeacherPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [TeacherPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/change-password', [TeacherPortalController::class, 'editPassword'])->name('change-password');
    Route::put('/change-password', [TeacherPortalController::class, 'updatePassword'])->name('change-password.update');
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable');
    Route::get('/library', [LibraryCatalogController::class, 'index'])->name('library.index');
    Route::post('/library/books/{book}/hold', [LibraryCatalogController::class, 'requestHold'])->name('library.hold')->whereNumber('book');
    Route::post('/library/holds/{hold}/cancel', [LibraryCatalogController::class, 'cancelHold'])->name('library.hold.cancel')->whereNumber('hold');
    $registerStaffAcademicRoutes();
});

Route::middleware(['portal.enforce', 'auth:student', 'use.guard:student', 'role:student', 'student.password'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/feedback', [StudentCourseFeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/courses/{subject}/teachers/{teacher}', [StudentCourseFeedbackController::class, 'create'])->name('feedback.create')->whereNumber(['subject', 'teacher']);
    Route::post('/feedback/courses/{subject}/teachers/{teacher}', [StudentCourseFeedbackController::class, 'store'])->name('feedback.store')->whereNumber(['subject', 'teacher']);
    Route::get('/grades', [StudentPortalController::class, 'grades'])->name('grades');
    Route::get('/grades/print', [StudentPortalController::class, 'gradesPrint'])->name('grades.print');
    Route::get('/academic-record', [StudentPortalController::class, 'academicRecord'])->name('academic-record');
    Route::get('/archive', [StudentPortalController::class, 'archiveIndex'])->name('archive');
    Route::get('/archive/{enrollment}', [StudentPortalController::class, 'archiveSemester'])->name('archive.semester')->whereNumber('enrollment');
    Route::get('/archive/{enrollment}/subjects/{subject}', [StudentPortalController::class, 'archiveSubject'])->name('archive.subject')->whereNumber(['enrollment', 'subject']);
    Route::get('/exam-results', [StudentPortalController::class, 'examResults'])->name('exam-results');
    Route::get('/courses', [StudentPortalController::class, 'courses'])->name('courses');
    Route::get('/courses/{subject}', [StudentPortalController::class, 'courseShow'])->name('courses.show');
    Route::get('/assignments', [StudentPortalController::class, 'assignments'])->name('assignments');
    Route::get('/quizzes', [StudentPortalController::class, 'quizzes'])->name('quizzes');
    Route::post('/assignments/{assignment}/submit', [StudentPortalController::class, 'submitAssignment'])->name('assignments.submit')->whereNumber('assignment');
    Route::delete('/assignments/{assignment}/submission', [StudentPortalController::class, 'destroyAssignmentSubmission'])->name('assignments.submission.destroy')->whereNumber('assignment');
    Route::post('/quizzes/{quiz}/submit', [StudentPortalController::class, 'submitQuiz'])->name('quizzes.submit')->whereNumber('quiz');
    Route::get('/course-outlines', [StudentPortalController::class, 'courseOutlines'])->name('course-outlines');
    Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('attendance');
    Route::get('/profile', [StudentPortalController::class, 'profile'])->name('profile');
    Route::get('/set-password', [StudentPortalController::class, 'editPasswordSetup'])->name('password-setup');
    Route::put('/set-password', [StudentPortalController::class, 'updatePasswordSetup'])->name('password-setup.update');
    Route::get('/change-password', [StudentPortalController::class, 'editPassword'])->name('change-password');
    Route::put('/change-password', [StudentPortalController::class, 'updatePassword'])->name('change-password.update');
    Route::get('/notifications', [StudentPortalController::class, 'notifications'])->name('notifications');
    Route::get('/fee-ledger', [StudentPortalController::class, 'feeLedger'])->name('fee-ledger');
    Route::get('/challan', [StudentPortalController::class, 'challan'])->name('challan');
    Route::post('/challan/print', [StudentPortalController::class, 'challanPrint'])->name('challan.print');
    Route::post('/challan/download', [StudentPortalController::class, 'challanDownload'])->name('challan.download');
    Route::get('/important-materials', [StudentPortalController::class, 'importantMaterialsIndex'])->name('important-materials.index');
    Route::get('/important-materials/files/{attachment}/download', [StudentPortalController::class, 'downloadImportantMaterial'])->whereNumber('attachment')->name('important-materials.download');
    Route::get('/important-materials/{subject}', [StudentPortalController::class, 'importantMaterialsShow'])->name('important-materials.show')->whereNumber('subject');
    Route::get('/course-files/{attachment}/download', [StudentPortalController::class, 'downloadCourseFile'])->whereNumber('attachment')->name('course-files.download');
    Route::get('/course-outlines/{outline}/book/download', [StudentPortalController::class, 'downloadCourseBook'])->whereNumber('outline')->name('course-outlines.book.download');
    Route::get('/assignments/{assignment}/file/download', [StudentPortalController::class, 'downloadAssignmentFile'])->whereNumber('assignment')->name('assignments.file.download');
    Route::get('/assignments/{assignment}/submission/download', [StudentPortalController::class, 'downloadAssignmentSubmission'])->whereNumber('assignment')->name('assignments.submission.download');
    Route::get('/quizzes/{quiz}/file/download', [StudentPortalController::class, 'downloadQuizFile'])->whereNumber('quiz')->name('quizzes.file.download');
    Route::get('/quizzes/{quiz}/submission/download', [StudentPortalController::class, 'downloadQuizSubmission'])->whereNumber('quiz')->name('quizzes.submission.download');
    Route::get('/online-classes', [OnlineClassController::class, 'studentIndex'])->name('online-classes');
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable');
    Route::get('/library', [LibraryCatalogController::class, 'index'])->name('library.index');
    Route::post('/library/books/{book}/hold', [LibraryCatalogController::class, 'requestHold'])->name('library.hold')->whereNumber('book');
    Route::post('/library/holds/{hold}/cancel', [LibraryCatalogController::class, 'cancelHold'])->name('library.hold.cancel')->whereNumber('hold');
    Route::get('/assignments/{assignment}/feedback', [AssignmentRosterController::class, 'studentFeedbackThread'])->name('assignments.feedback')->whereNumber('assignment');
    Route::post('/assignments/{assignment}/feedback', [AssignmentRosterController::class, 'storeStudentFeedback'])->name('assignments.feedback.store')->whereNumber('assignment');
    Route::get('/quizzes/{quiz}/feedback', [QuizRosterController::class, 'studentFeedbackThread'])->name('quizzes.feedback')->whereNumber('quiz');
    Route::post('/quizzes/{quiz}/feedback', [QuizRosterController::class, 'storeStudentFeedback'])->name('quizzes.feedback.store')->whereNumber('quiz');
});

Route::middleware(['portal.enforce', 'auth:admin', 'use.guard:admin', 'role:admin,assistant', EnsureStaffRoutePermission::class])->group(function () use ($registerStaffAcademicRoutes) {
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
    Route::post('/timetable/documents', [TimetableController::class, 'storeDocument'])->name('timetable.documents.store');
    Route::delete('/timetable/documents/{document}', [TimetableController::class, 'destroyDocument'])->name('timetable.documents.destroy');
    $registerStaffAcademicRoutes();
    Route::get('/attendance/sheets', [AttendanceSheetPrintController::class, 'create'])->name('attendance.sheets');
    Route::get('/attendance/sheets/print', [AttendanceSheetPrintController::class, 'print'])->name('attendance.sheets.print');
});

Route::middleware(['portal.enforce', 'auth:admin', 'use.guard:admin', 'role:admin,assistant', EnsureStaffRoutePermission::class])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
});

$registerLibraryPortalRoutes = require __DIR__.'/library-portal.php';

Route::middleware(['portal.enforce', 'auth:admin', 'use.guard:admin', EnsureStaffRoutePermission::class])
    ->prefix('library')
    ->name('library.')
    ->group($registerLibraryPortalRoutes);

Route::middleware(['portal.enforce', 'auth:librarian', 'use.guard:librarian', EnsureStaffRoutePermission::class])
    ->prefix('librarian')
    ->name('librarian.')
    ->group(function () use ($registerLibraryPortalRoutes) {
        $registerLibraryPortalRoutes();
        Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    });

Route::middleware(['portal.enforce', 'auth:admin', 'use.guard:admin', 'role:admin', EnsureStaffRoutePermission::class])->group(function () {
    Route::put('librarians/accounts/{user}', [LibrarianController::class, 'accountsUpdate'])->whereNumber('user')->name('librarians.accounts.update');
    Route::resource('librarians', LibrarianController::class)
        ->except(['show'])
        ->parameters(['librarians' => 'user']);
});

Route::middleware(['portal.enforce', 'auth:admin', 'use.guard:admin', 'role:admin,assistant', EnsureStaffRoutePermission::class])->group(function () {
    Route::get('/course-outline-files', [CourseOutlineController::class, 'filesIndex'])->name('course-outline-files.index');
    Route::post('/course-outline-files/attachments', [CourseOutlineController::class, 'storeAttachments'])->name('course-outline-files.attachments.store');
    Route::delete('/course-outline-files/attachments/{attachment}', [CourseOutlineController::class, 'destroyAttachment'])->name('course-outline-files.attachments.destroy')->whereNumber('attachment');

    Route::get('teachers/accounts', [TeacherController::class, 'accountsIndex'])->name('teachers.accounts.index');
    Route::put('teachers/accounts/{user}', [TeacherController::class, 'accountsUpdate'])->whereNumber('user')->name('teachers.accounts.update');
    Route::resource('teachers', TeacherController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::get('teachers/{user}/edit', [TeacherController::class, 'edit'])->name('teachers.edit')->whereNumber('user');
    Route::put('teachers/{user}', [TeacherController::class, 'update'])->name('teachers.update')->whereNumber('user');
    Route::post('teachers/{user}/resign', [TeacherController::class, 'resign'])->name('teachers.resign')->whereNumber('user');

    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [StudentController::class, 'index'])->name('index');
        Route::get('/roster-export', [StudentController::class, 'rosterExportForm'])->name('roster-export');
        Route::post('/roster-export', [StudentController::class, 'exportFilteredRoster'])->name('roster-export.download');
        Route::get('/check-roll', [StudentController::class, 'checkRollDuplicate'])->name('check-roll');
        Route::get('/create', [StudentController::class, 'create'])->name('create');
        Route::post('/', [StudentController::class, 'store'])->name('store');
        Route::get('/accounts', [StudentController::class, 'accountsIndex'])->name('accounts.index');
        Route::put('/accounts/{student}', [StudentController::class, 'accountsUpdate'])->whereNumber('student')->name('accounts.update');
        Route::view('/reports', 'lms.students.reports')->name('reports');
        Route::get('/bulk-semester-transfer', [StudentBulkSemesterTransferController::class, 'create'])->name('bulk-semester-transfer');
        Route::post('/bulk-semester-transfer', [StudentBulkSemesterTransferController::class, 'store'])->name('bulk-semester-transfer.store');
        Route::get('/transfers', [StudentTransferController::class, 'create'])->name('transfers');
        Route::post('/transfers', [StudentTransferController::class, 'store'])->name('transfers.store');
        Route::get('/section-transfer', [StudentSectionTransferController::class, 'create'])->name('section-transfer');
        Route::get('/section-transfer/enrollments', [StudentSectionTransferController::class, 'enrollmentsInBatch'])->name('section-transfer.enrollments');
        Route::post('/section-transfer', [StudentSectionTransferController::class, 'store'])->name('section-transfer.store');
        Route::get('/operations/search', [StudentController::class, 'operationsSearch'])->name('operations.search');
        Route::get('/operations', [StudentController::class, 'operations'])->name('operations');
        Route::post('/{student}/deactivate', [StudentController::class, 'deactivate'])->whereNumber('student')->name('deactivate');
        Route::post('/{student}/purge', [StudentController::class, 'purge'])->whereNumber('student')->name('purge');
        Route::post('/{student}/activate', [StudentController::class, 'activate'])->whereNumber('student')->name('activate');
        Route::get('/{student}/edit', [StudentController::class, 'edit'])->whereNumber('student')->name('edit');
        Route::put('/{student}', [StudentController::class, 'update'])->whereNumber('student')->name('update');
        Route::post('/{student}/portal-login', [StudentController::class, 'managePortalLogin'])->whereNumber('student')->name('portal-login.manage');
        Route::get('/{student}/fee-record/print', [StudentController::class, 'feeRecordPrint'])->whereNumber('student')->name('fee-record.print');
        Route::get('/{student}/enrollment-slip/print', [StudentController::class, 'enrollmentSlipPrint'])->whereNumber('student')->name('enrollment-slip.print');
        Route::get('/{student}/fee-record', [StudentController::class, 'feeRecord'])->whereNumber('student')->name('fee-record');
        Route::patch('/{student}/fee-charges/{charge}', [FeeController::class, 'updateStudentFundCharge'])->whereNumber(['student', 'charge'])->name('fee-charges.update');
        Route::delete('/{student}/fee-charges/{charge}', [FeeController::class, 'destroyStudentFundCharge'])->whereNumber(['student', 'charge'])->name('fee-charges.destroy');
        Route::get('/{student}/export', [StudentController::class, 'exportProfileForm'])->whereNumber('student')->name('export');
        Route::post('/{student}/export', [StudentController::class, 'exportProfileDownload'])->whereNumber('student')->name('export.download');
        Route::get('/{student}/progress', [StudentController::class, 'progress'])->whereNumber('student')->name('progress');
        Route::get('/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('show');
    });

    Route::resource('announcements', AdminAnnouncementController::class)->except(['show']);

    Route::prefix('course-feedback')->name('course-feedback.')->group(function () {
        Route::resource('questions', CourseFeedbackQuestionController::class)->except(['show']);
        Route::get('/assignments', [CourseFeedbackAssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/create', [CourseFeedbackAssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [CourseFeedbackAssignmentController::class, 'store'])->name('assignments.store');
        Route::post('/assignments/{assignment}/toggle', [CourseFeedbackAssignmentController::class, 'toggle'])->name('assignments.toggle')->whereNumber('assignment');
        Route::delete('/assignments/{assignment}', [CourseFeedbackAssignmentController::class, 'destroy'])->name('assignments.destroy')->whereNumber('assignment');
        Route::get('/reports', [CourseFeedbackReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [CourseFeedbackReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/subject', [CourseFeedbackReportController::class, 'subject'])->name('reports.subject');
        Route::get('/reports/teacher', [CourseFeedbackReportController::class, 'teacher'])->name('reports.teacher');
    });

    Route::prefix('enquiries')->name('enquiries.')->group(function () {
        Route::get('/', [EnquiryController::class, 'index'])->name('index');
        Route::get('/create', [EnquiryController::class, 'create'])->name('create');
        Route::post('/', [EnquiryController::class, 'store'])->name('store');
        Route::get('/{enquiry}/edit', [EnquiryController::class, 'edit'])->name('edit');
        Route::post('/{enquiry}/offer-letter', [EnquiryController::class, 'offerLetter'])->whereNumber('enquiry')->name('offer-letter');
        Route::post('/{enquiry}/offer-letter/download', [EnquiryController::class, 'offerLetterDownload'])->whereNumber('enquiry')->name('offer-letter.download');
        Route::post('/{enquiry}/offer-letter/email', [EnquiryController::class, 'offerLetterEmail'])->whereNumber('enquiry')->name('offer-letter.email');
        Route::patch('/{enquiry}', [EnquiryController::class, 'update'])->name('update');
        Route::delete('/{enquiry}', [EnquiryController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('interviews')->name('interviews.')->group(function () {
        Route::get('/', [InterviewSessionController::class, 'index'])->name('index');
        Route::post('/', [InterviewSessionController::class, 'store'])->name('store');
        Route::get('/challans/create', [EnquiryChallanController::class, 'create'])->name('challans.create');
        Route::post('/challans', [EnquiryChallanController::class, 'store'])->name('challans.store');
        Route::get('/challans/{enquiryChallan}/edit', [EnquiryChallanController::class, 'edit'])->whereNumber('enquiryChallan')->name('challans.edit');
        Route::patch('/challans/{enquiryChallan}', [EnquiryChallanController::class, 'update'])->whereNumber('enquiryChallan')->name('challans.update');
        Route::get('/challans/{enquiryChallan}/print', [EnquiryChallanController::class, 'print'])->whereNumber('enquiryChallan')->name('challans.print');
        Route::get('/{interview}', [InterviewSessionController::class, 'show'])->whereNumber('interview')->name('show');
        Route::patch('/{interview}', [InterviewSessionController::class, 'update'])->whereNumber('interview')->name('update');
        Route::delete('/{interview}/entries/{entry}', [InterviewSessionController::class, 'destroyEntry'])->whereNumber('interview')->whereNumber('entry')->name('entries.destroy');
        Route::delete('/{interview}', [InterviewSessionController::class, 'destroy'])->whereNumber('interview')->name('destroy');
        Route::get('/{interview}/print', [InterviewSessionController::class, 'print'])->whereNumber('interview')->name('print');
    });

    Route::prefix('fees')->name('fees.')->group(function () {
        Route::redirect('/', '/fees/receipts');
        Route::get('/generate', [FeeController::class, 'generate'])->name('generate');
        Route::post('/generate', [FeeController::class, 'generateStore'])->name('generate.store');
        Route::get('/generate/students', [FeeController::class, 'generateStudents'])->name('generate.students');
        Route::get('/generate/student-prefill', [FeeController::class, 'generateStudentPrefill'])->name('generate.student-prefill');
        Route::get('/generate-bulk', [FeeController::class, 'generateBulk'])->name('generate.bulk');
        Route::get('/generate-bulk/students', [FeeController::class, 'generateBulkStudents'])->name('generate.bulk.students');
        Route::post('/generate-bulk', [FeeController::class, 'generateBulkStore'])->name('generate.bulk.store');
        Route::get('/installments', [FeeController::class, 'installments'])->name('installments');
        Route::post('/installments', [FeeController::class, 'installmentsUpdate'])->name('installments.update');
        Route::get('/funds', [FeeController::class, 'funds'])->name('funds');
        Route::post('/funds/types', [FeeController::class, 'fundTypeStore'])->name('funds.types.store');
        Route::put('/funds/types/{fund}', [FeeController::class, 'fundTypeUpdate'])->name('funds.types.update');
        Route::post('/funds', [FeeController::class, 'fundsStore'])->name('funds.store');
        Route::redirect('/student-fee-report', '/students')->name('student-fee-report');
        Route::get('/prior-semester-dues', [FeeController::class, 'priorSemesterDues'])->name('prior-semester-dues');
        Route::get('/prior-semester-dues/export', [FeeController::class, 'priorSemesterDuesExport'])->name('prior-semester-dues.export');
        Route::get('/prior-semester-dues/{student}/print', [FeeController::class, 'priorSemesterDuesPrint'])->whereNumber('student')->name('prior-semester-dues.print');
        Route::get('/prior-semester-dues/{student}', [FeeController::class, 'priorSemesterDuesShow'])->whereNumber('student')->name('prior-semester-dues.show');
        Route::get('/challans', [FeeController::class, 'challans'])->name('challans');
        Route::get('/challans/students', [FeeController::class, 'challansStudentsInBatch'])->name('challans.students');
        Route::post('/challans/print-individual', [FeeController::class, 'challanPrintIndividual'])->name('challans.print-individual');
        Route::post('/challans/print-batch', [FeeController::class, 'challanPrintBatch'])->name('challans.print-batch');
        Route::get('/challans/{challan}/print', [FeeController::class, 'challanPrint'])->name('challans.print');
        Route::get('/challan-settings', [ChallanSettingsController::class, 'edit'])->name('challan-settings');
        Route::put('/challan-settings', [ChallanSettingsController::class, 'update'])->name('challan-settings.update');
        Route::get('/monthly-challan', [FeeController::class, 'monthlyChallan'])->name('monthly-challan');
        Route::post('/monthly-challan', [FeeController::class, 'monthlyChallanStore'])->name('monthly-challan.store');
        Route::get('/receipts/history', [FeeController::class, 'receiptsHistory'])->name('receipts.history');
        Route::get('/receipts/students', [FeeController::class, 'receiptsStudentsSearch'])->name('receipts.students');
        Route::get('/receipts/student/{student}/due-form', [FeeController::class, 'receiptsStudentDueForm'])->whereNumber('student')->name('receipts.due-form');
        Route::post('/receipts/student/{student}/prepare-advance', [FeeController::class, 'receiptsPrepareAdvance'])->whereNumber('student')->name('receipts.prepare-advance');
        Route::get('/receipts/{payment}/print', [FeeController::class, 'receiptPrint'])->whereNumber('payment')->name('receipts.print');
        Route::get('/receipts/{payment}', [FeeController::class, 'receiptShow'])->whereNumber('payment')->name('receipts.show');
        Route::post('/receipts/{payment}/fine', [FeeController::class, 'receiptAddFineStore'])->whereNumber('payment')->name('receipts.add-fine');
        Route::post('/receipts/{payment}/fine/{allocation}/remove', [FeeController::class, 'receiptRemoveFineStore'])->whereNumber(['payment', 'allocation'])->name('receipts.remove-fine');
        Route::get('/receipts', [FeeController::class, 'receipts'])->name('receipts');
        Route::post('/receipts', [FeeController::class, 'receiptsStore'])->name('receipts.store');
        Route::get('/void-receipt/lookup', [FeeController::class, 'voidReceiptLookup'])->name('void-receipt.lookup');
        Route::get('/void-receipt', [FeeController::class, 'voidReceipt'])->name('void-receipt');
        Route::post('/void-receipt', [FeeController::class, 'voidReceiptStore'])->name('void-receipt.store');
        Route::get('/void-discount', [FeeController::class, 'voidDiscount'])->name('void-discount');
        Route::post('/void-discount', [FeeController::class, 'voidDiscountStore'])->name('void-discount.store');
        Route::get('/packages', [FeeController::class, 'packages'])->name('packages');
        Route::post('/packages', [FeeController::class, 'packagesStore'])->name('packages.store');
        Route::get('/update', [FeeController::class, 'updateFee'])->name('update');
        Route::get('/update/student-prefill', [FeeController::class, 'updateFeePrefill'])->name('update.student-prefill');
        Route::post('/update', [FeeController::class, 'updateFeeStore'])->name('update.store');
        Route::get('/revise-discount', [FeeController::class, 'reviseDiscount'])->name('revise-discount');
        Route::get('/revise-discount/student-prefill', [FeeController::class, 'reviseDiscountPrefill'])->name('revise-discount.student-prefill');
        Route::post('/revise-discount', [FeeController::class, 'reviseDiscountStore'])->name('revise-discount.store');
        Route::get('/edit-funds', [FeeController::class, 'editFunds'])->name('edit-funds');
        Route::get('/edit-funds/student/{student}/charges', [FeeController::class, 'editFundsStudentCharges'])->whereNumber('student')->name('edit-funds.charges');
        Route::get('/balance-sheet', [FeeController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('/collection', [FeeController::class, 'collection'])->name('collection');
        Route::get('/reports', [FeeController::class, 'reports'])->name('reports');
        Route::get('/transactions', [FeeController::class, 'transactions'])->name('transactions');
        Route::get('/class-funds', [FeeController::class, 'classFunds'])->name('class-funds');
        Route::post('/class-funds', [FeeController::class, 'classFundsStore'])->name('class-funds.store');
        Route::post('/class-funds/remove', [FeeController::class, 'classFundsRemove'])->name('class-funds.remove');
    });

    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::redirect('/', '/accounting/day-close')->name('index');
        Route::get('/expenses', [AccountingExpenseReportController::class, 'index'])->name('expenses');
        Route::get('/expenses/print', [AccountingExpenseReportController::class, 'print'])->name('expenses.print');
        Route::get('/day-close', [AccountingDailyCloseController::class, 'index'])->name('day-close');
        Route::get('/balance', [AccountingDailyCloseController::class, 'balance'])->name('balance');
        Route::get('/categories', [AccountingDailyCloseController::class, 'categories'])->name('categories');
        Route::post('/day-close/balance', [AccountingDailyCloseController::class, 'storeBalanceAddition'])->name('day-close.balance.store');
        Route::delete('/day-close/balance/{balanceAddition}', [AccountingDailyCloseController::class, 'destroyBalanceAddition'])->name('day-close.balance.destroy');
        Route::post('/day-close/expenses', [AccountingDailyCloseController::class, 'storeExpense'])->name('day-close.expenses.store');
        Route::delete('/day-close/expenses/{expense}', [AccountingDailyCloseController::class, 'destroyExpense'])->name('day-close.expenses.destroy');
        Route::post('/day-close/close', [AccountingDailyCloseController::class, 'closeDay'])->name('day-close.close');
        Route::post('/expense-categories', [AccountingDailyCloseController::class, 'storeCategory'])->name('expense-categories.store');
        Route::put('/expense-categories/{category}', [AccountingDailyCloseController::class, 'updateCategory'])->name('expense-categories.update');
        Route::delete('/expense-categories/{category}', [AccountingDailyCloseController::class, 'destroyCategory'])->name('expense-categories.destroy');
    });

    Route::prefix('academic')->name('academic.')->group(function () {
        Route::resource('years', AcademicYearController::class)->parameters(['years' => 'academic_year'])->except(['show']);
        Route::resource('levels', AcademicLevelController::class)->parameters(['levels' => 'academic_level'])->except(['show']);
        Route::resource('subjects', SubjectController::class)->except(['show']);
    });

    Route::post('batches/bulk', [BatchController::class, 'storeBulk'])->name('batches.bulk.store');
    Route::resource('batches', BatchController::class)->except(['show']);
    Route::post('batches/{batch}/subjects', [BatchSubjectController::class, 'store'])->name('batches.subjects.store');
    Route::patch('batches/{batch}/subjects/{subject}', [BatchSubjectController::class, 'update'])->name('batches.subjects.update');
    Route::delete('batches/{batch}/subjects/{subject}', [BatchSubjectController::class, 'destroy'])->name('batches.subjects.destroy');

    Route::view('/hr-staff', 'lms.staff.index')->name('staff.index');

    Route::prefix('updates')->name('updates.')->group(function () {
        Route::view('/', 'lms.updates.index')->name('index');
        Route::view('/news', 'lms.updates.news')->name('news');
        Route::view('/events', 'lms.updates.events')->name('events');
        Route::view('/complaints', 'lms.updates.complaints')->name('complaints');
        Route::view('/lectures', 'lms.updates.lectures')->name('lectures');
        Route::view('/zoom', 'lms.updates.zoom')->name('zoom');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsBrandingController::class, 'edit'])->name('index');
        Route::put('/', [SettingsBrandingController::class, 'update'])->name('update');
        Route::get('/tutorial-videos', [SettingsTutorialVideosController::class, 'edit'])->name('tutorial-videos');
        Route::put('/tutorial-videos', [SettingsTutorialVideosController::class, 'update'])->name('tutorial-videos.update');
        Route::get('/users', [SettingsStaffUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [SettingsStaffUserController::class, 'create'])->name('users.create');
        Route::post('/users', [SettingsStaffUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [SettingsStaffUserController::class, 'edit'])->name('users.edit')->whereNumber('user');
        Route::put('/users/{user}', [SettingsStaffUserController::class, 'update'])->name('users.update')->whereNumber('user');
        Route::delete('/users/{user}', [SettingsStaffUserController::class, 'destroy'])->name('users.destroy')->whereNumber('user');
        Route::view('/roles', 'lms.settings.roles')->name('roles');
        Route::view('/audit', 'lms.settings.audit')->name('audit');
    });

});
