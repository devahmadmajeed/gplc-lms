<?php

use App\Http\Controllers\Lms\AssignmentController;
use App\Http\Controllers\Lms\AssignmentRosterController;
use App\Http\Controllers\Lms\AssignmentTrackingController;
use App\Http\Controllers\Lms\AttendanceController;
use App\Http\Controllers\Lms\AttendanceReportController;
use App\Http\Controllers\Lms\AwardingSheetController;
use App\Http\Controllers\Lms\StudentAttendanceReportController;
use App\Http\Controllers\Lms\CourseOutlineController;
use App\Http\Controllers\Lms\ExamSettingsController;
use App\Http\Controllers\Lms\ImportantStudyMaterialController;
use App\Http\Controllers\Lms\OnlineClassController;
use App\Http\Controllers\Lms\QuizController;
use App\Http\Controllers\Lms\QuizRosterController;
use App\Http\Controllers\Lms\ResultCardController;
use App\Http\Controllers\Lms\MidTermResultsController;
use App\Http\Controllers\Lms\SessionalMarksheetController;
use App\Http\Controllers\Lms\SubmissionGradingController;
use App\Models\Assignment;
use App\Models\Quiz;
use Illuminate\Support\Facades\Route;

return function (): void {
    Route::get('/course-outlines', [CourseOutlineController::class, 'index'])->name('course-outlines.index');
    Route::get('/course-outlines/create', [CourseOutlineController::class, 'create'])->name('course-outlines.create');
    Route::post('/course-outlines', [CourseOutlineController::class, 'store'])->name('course-outlines.store');
    Route::post('/course-outlines/{courseOutline}/copy', [CourseOutlineController::class, 'copyToSection'])->name('course-outlines.copy');
    Route::post('/course-outlines/{courseOutline}/link', [CourseOutlineController::class, 'linkToSection'])->name('course-outlines.link');
    Route::get('/course-outlines/{courseOutline}/edit', [CourseOutlineController::class, 'edit'])->name('course-outlines.edit');
    Route::put('/course-outlines/{courseOutline}', [CourseOutlineController::class, 'update'])->name('course-outlines.update');
    Route::delete('/course-outlines/{courseOutline}', [CourseOutlineController::class, 'destroy'])->name('course-outlines.destroy');
    Route::post('/course-outlines/{courseOutline}/topics', [CourseOutlineController::class, 'storeTopic'])->name('course-outlines.topics.store');
    Route::put('/course-outlines/{courseOutline}/topics/{topic}', [CourseOutlineController::class, 'updateTopic'])->name('course-outlines.topics.update');
    Route::patch('/course-outlines/{courseOutline}/topics/{topic}/completion', [CourseOutlineController::class, 'updateTopicCompletion'])->name('course-outlines.topics.completion');
    Route::delete('/course-outlines/{courseOutline}/topics/{topic}', [CourseOutlineController::class, 'destroyTopic'])->name('course-outlines.topics.destroy');
    Route::post('/course-outlines/{courseOutline}/topics/{topic}/modules', [CourseOutlineController::class, 'storeModule'])->name('course-outlines.modules.store');
    Route::put('/course-outlines/{courseOutline}/topics/{topic}/modules/{module}', [CourseOutlineController::class, 'updateModule'])->name('course-outlines.modules.update');
    Route::delete('/course-outlines/{courseOutline}/topics/{topic}/modules/{module}', [CourseOutlineController::class, 'destroyModule'])->name('course-outlines.modules.destroy');

    Route::get('/important-materials', [ImportantStudyMaterialController::class, 'index'])->name('important-materials.index');
    Route::post('/important-materials/attachments', [ImportantStudyMaterialController::class, 'storeAttachments'])->name('important-materials.attachments.store');
    Route::put('/important-materials/attachments/{attachment}', [ImportantStudyMaterialController::class, 'updateAttachment'])->name('important-materials.attachments.update')->whereNumber('attachment');
    Route::delete('/important-materials/attachments/{attachment}', [ImportantStudyMaterialController::class, 'destroyAttachment'])->name('important-materials.attachments.destroy')->whereNumber('attachment');

    Route::get('/assignments/tracking', [AssignmentTrackingController::class, 'index'])->name('assignments.tracking');
    Route::get('/quizzes/tracking', [AssignmentTrackingController::class, 'index'])->name('quizzes.tracking');
    Route::resource('assignments', AssignmentController::class)->except(['show']);
    Route::get('assignments/{assignment}/roster', [AssignmentRosterController::class, 'show'])->name('assignments.roster')->whereNumber('assignment');
    Route::put('assignments/{assignment}/roster-settings', [AssignmentRosterController::class, 'updateSettings'])->name('assignments.roster.settings')->whereNumber('assignment');
    Route::put('assignments/{assignment}/roster-marks', [AssignmentRosterController::class, 'updateMarks'])->name('assignments.roster.marks')->whereNumber('assignment');
    Route::post('assignments/{assignment}/allowed-students', [AssignmentRosterController::class, 'syncAllowedStudents'])->name('assignments.allowed-students')->whereNumber('assignment');
    Route::get('assignments/{assignment}/students/{student}/feedback', [AssignmentRosterController::class, 'feedbackThread'])->name('assignments.feedback.thread')->whereNumber(['assignment', 'student']);
    Route::post('assignments/{assignment}/students/{student}/feedback', [AssignmentRosterController::class, 'storeFeedback'])->name('assignments.feedback.store-teacher')->whereNumber(['assignment', 'student']);
    Route::post('assignments/{assignment}/students/{student}/reassign', [AssignmentRosterController::class, 'reassignSubmission'])->name('assignments.submission.reassign')->whereNumber(['assignment', 'student']);
    Route::get('assignments/{assignment}/submissions', static fn (Assignment $assignment) => redirect(staff_route('assignments.roster', $assignment)))->name('assignments.submissions.index')->whereNumber('assignment');
    Route::put('assignment-submissions/{submission}', [SubmissionGradingController::class, 'updateAssignmentSubmission'])
        ->name('assignment-submissions.update')->whereNumber('submission');

    Route::resource('quizzes', QuizController::class)->except(['show']);
    Route::post('quizzes/{quiz}/assign-section', [QuizController::class, 'assignToSection'])->name('quizzes.assign-section')->whereNumber('quiz');
    Route::get('quizzes/{quiz}/roster', [QuizRosterController::class, 'show'])->name('quizzes.roster')->whereNumber('quiz');
    Route::put('quizzes/{quiz}/roster-settings', [QuizRosterController::class, 'updateSettings'])->name('quizzes.roster.settings')->whereNumber('quiz');
    Route::put('quizzes/{quiz}/roster-marks', [QuizRosterController::class, 'updateMarks'])->name('quizzes.roster.marks')->whereNumber('quiz');
    Route::post('quizzes/{quiz}/allowed-students', [QuizRosterController::class, 'syncAllowedStudents'])->name('quizzes.allowed-students')->whereNumber('quiz');
    Route::get('quizzes/{quiz}/students/{student}/feedback', [QuizRosterController::class, 'feedbackThread'])->name('quizzes.feedback.thread')->whereNumber(['quiz', 'student']);
    Route::post('quizzes/{quiz}/students/{student}/feedback', [QuizRosterController::class, 'storeFeedback'])->name('quizzes.feedback.store-teacher')->whereNumber(['quiz', 'student']);
    Route::post('quizzes/{quiz}/students/{student}/reassign', [QuizRosterController::class, 'reassignSubmission'])->name('quizzes.submission.reassign')->whereNumber(['quiz', 'student']);
    Route::get('quizzes/{quiz}/submissions', static fn (Quiz $quiz) => redirect(staff_route('quizzes.roster', $quiz)))->name('quizzes.submissions.index')->whereNumber('quiz');
    Route::put('quiz-submissions/{submission}', [SubmissionGradingController::class, 'updateQuizSubmission'])
        ->name('quiz-submissions.update')->whereNumber('submission');

    Route::resource('online-classes', OnlineClassController::class)->except(['show']);

    Route::prefix('marksheets')->name('marksheets.')->group(function () {
        Route::get('/', [SessionalMarksheetController::class, 'index'])->name('index');
        Route::post('/store', [SessionalMarksheetController::class, 'store'])->name('store');
        Route::post('/print', [SessionalMarksheetController::class, 'print'])->name('print');
    });

    Route::prefix('result-cards')->name('result-cards.')->group(function () {
        Route::get('/', [ResultCardController::class, 'index'])->name('index');
        Route::get('/students', [ResultCardController::class, 'searchStudents'])->name('students');
        Route::get('/print', [ResultCardController::class, 'print'])->name('print');
    });

    Route::prefix('awarding-sheets')->name('awarding-sheets.')->group(function () {
        Route::get('/', [AwardingSheetController::class, 'index'])->name('index');
        Route::get('/print', [AwardingSheetController::class, 'print'])->name('print');
    });

    Route::get('/mid-term-results', [MidTermResultsController::class, 'index'])->name('mid-term-results.index');
    Route::get('/mid-term-results/print', [MidTermResultsController::class, 'print'])->name('mid-term-results.print');

    Route::prefix('exam-settings')->name('exam-settings.')->group(function () {
        Route::get('/', [ExamSettingsController::class, 'edit'])->name('index');
        Route::put('/', [ExamSettingsController::class, 'update'])->name('update');
    });

    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::post('/', [AttendanceController::class, 'store'])->name('store');
        Route::post('/shift-subject', [AttendanceController::class, 'shiftToSubject'])->name('shift-subject');
        Route::put('/{attendanceSession}', [AttendanceController::class, 'update'])->name('update');
        Route::get('/report', [AttendanceReportController::class, 'index'])->name('report');
        Route::get('/report/student', [StudentAttendanceReportController::class, 'create'])->name('report.student');
        Route::get('/report/student/students', [StudentAttendanceReportController::class, 'searchStudents'])->name('report.student.students');
        Route::get('/report/student/print', [StudentAttendanceReportController::class, 'print'])->name('report.student.print');
        Route::get('/report/section/print', [StudentAttendanceReportController::class, 'printSection'])->name('report.section.print');
        Route::get('/sessions/{attendanceSession}', [AttendanceReportController::class, 'show'])
            ->name('sessions.show')
            ->whereNumber('attendanceSession');
        Route::delete('/sessions/{attendanceSession}', [AttendanceReportController::class, 'destroy'])
            ->name('sessions.destroy')
            ->whereNumber('attendanceSession');
    });
};
