<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Quiz;
use App\Models\QuizSubmission;

final class GradeResultPresentation
{
    /**
     * Tailwind classes for on-screen grade report cells.
     */
    public static function tailwindFor(?string $gradeLabel): string
    {
        return match ($gradeLabel) {
            'pass' => 'inline-block rounded-md bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800',
            'fail' => 'inline-block rounded-md bg-red-100 px-2 py-0.5 font-bold text-red-800',
            'merit' => 'inline-block rounded-md bg-sky-100 px-2 py-0.5 font-bold text-sky-800',
            'distinction' => 'inline-block rounded-md bg-violet-100 px-2 py-0.5 font-bold text-violet-800',
            default => 'font-bold text-ink',
        };
    }

    /**
     * CSS class names for print report card result cells.
     */
    public static function printClassFor(?string $gradeLabel): string
    {
        return match ($gradeLabel) {
            'pass' => 'grade-pass',
            'fail' => 'grade-fail',
            'merit' => 'grade-merit',
            'distinction' => 'grade-distinction',
            default => '',
        };
    }

    public static function labelFromAssignment(Assignment $assignment, ?AssignmentSubmission $submission): ?string
    {
        if ($submission === null || ! $assignment->submissionIsGraded($submission)) {
            return null;
        }

        return $assignment->usesPfmdGrading() ? $submission->grade_label : null;
    }

    public static function labelFromQuiz(Quiz $quiz, ?QuizSubmission $submission): ?string
    {
        if ($submission === null || ! $quiz->submissionIsGraded($submission)) {
            return null;
        }

        return $quiz->usesPfmdGrading() ? $submission->grade_label : null;
    }
}
