<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Assignment extends Model
{
    public const GRADING_PERCENTAGE = 'percentage';

    public const GRADING_MARKS = 'marks';

    public const GRADING_PFMD = 'pfmd';

    protected $fillable = [
        'batch_id',
        'created_by_user_id',
        'subject_id',
        'student_id',
        'title',
        'due_on',
        'due_at',
        'instructions',
        'pdf_path',
        'max_marks',
        'grading_scheme',
        'allow_late_submission',
        'late_due_at',
        'submissions_closed',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'due_at' => 'datetime',
            'late_due_at' => 'datetime',
            'allow_late_submission' => 'boolean',
            'submissions_closed' => 'boolean',
            'max_marks' => 'decimal:2',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function allowedStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'assignment_allowed_students')
            ->withPivot('resubmit_until')
            ->withTimestamps();
    }

    public function scopeForTeacher(Builder $query, int $teacherUserId): Builder
    {
        return $query
            ->where(function ($ownership) use ($teacherUserId): void {
                $ownership->where('assignments.created_by_user_id', $teacherUserId)
                    ->orWhereNull('assignments.created_by_user_id');
            })
            ->whereExists(function ($sub) use ($teacherUserId): void {
                $sub->select(DB::raw(1))
                    ->from('batch_subjects')
                    ->whereColumn('batch_subjects.batch_id', 'assignments.batch_id')
                    ->where(function ($teacherMatch) use ($teacherUserId): void {
                        $teacherMatch->where('batch_subjects.teacher_user_id', $teacherUserId)
                            ->orWhere('batch_subjects.teacher_2_user_id', $teacherUserId);
                    })
                    ->where(function ($subjectMatch): void {
                        $subjectMatch->whereNull('assignments.subject_id')
                            ->orWhereColumn('batch_subjects.subject_id', 'assignments.subject_id');
                    });
            });
    }

    public function isAccessibleByTeacher(int $teacherUserId): bool
    {
        if ($this->created_by_user_id !== null && (int) $this->created_by_user_id !== $teacherUserId) {
            return false;
        }

        $query = DB::table('batch_subjects')
            ->where('batch_id', $this->batch_id)
            ->where(function ($teacherMatch) use ($teacherUserId): void {
                $teacherMatch->where('teacher_user_id', $teacherUserId)
                    ->orWhere('teacher_2_user_id', $teacherUserId);
            });

        if ($this->subject_id !== null) {
            $query->where('subject_id', $this->subject_id);
        }

        return $query->exists();
    }

    public function studentResubmitUntil(Student $student): ?\Carbon\Carbon
    {
        $allowed = $this->allowedStudents()->where('students.id', $student->id)->first();
        if ($allowed?->pivot?->resubmit_until === null) {
            return null;
        }

        return \Carbon\Carbon::parse($allowed->pivot->resubmit_until);
    }

    public function feedbackMessages(): HasMany
    {
        return $this->hasMany(AssignmentFeedbackMessage::class);
    }

    public static function gradingSchemeOptions(): array
    {
        return config('lms.assignment_grading_schemes', []);
    }

    public function gradingSchemeLabel(): string
    {
        return self::gradingSchemeOptions()[$this->grading_scheme ?? self::GRADING_MARKS]
            ?? ucfirst((string) $this->grading_scheme);
    }

    public function usesPercentageGrading(): bool
    {
        return ($this->grading_scheme ?? self::GRADING_MARKS) === self::GRADING_PERCENTAGE;
    }

    public function usesMarksGrading(): bool
    {
        return ($this->grading_scheme ?? self::GRADING_MARKS) === self::GRADING_MARKS;
    }

    public function usesPfmdGrading(): bool
    {
        return ($this->grading_scheme ?? self::GRADING_MARKS) === self::GRADING_PFMD;
    }

    public function rosterMarkingColumnLabel(): string
    {
        return match ($this->grading_scheme ?? self::GRADING_MARKS) {
            self::GRADING_PERCENTAGE => 'Percentage',
            self::GRADING_PFMD => 'Grade',
            default => 'Marks',
        };
    }

    public function submissionIsGraded(?AssignmentSubmission $submission): bool
    {
        if ($submission === null) {
            return false;
        }

        if ($this->usesPfmdGrading()) {
            return filled($submission->grade_label);
        }

        return $submission->marks !== null;
    }

    public function formatSubmissionGrade(?AssignmentSubmission $submission): ?string
    {
        if (! $this->submissionIsGraded($submission)) {
            return null;
        }

        if ($this->usesPfmdGrading()) {
            $labels = config('lms.assignment_pfmd_grades', []);

            return $labels[$submission->grade_label] ?? ucfirst((string) $submission->grade_label);
        }

        if ($this->usesPercentageGrading()) {
            return number_format((float) $submission->marks, 0).'%';
        }

        $obtained = \App\Support\MarkDisplay::format($submission->marks);
        if ($this->max_marks !== null) {
            return $obtained.'/'.\App\Support\MarkDisplay::format($this->max_marks);
        }

        return $obtained;
    }

    /**
     * @return array{label: string, class: string}
     */
    public function rosterStatusFor(?AssignmentSubmission $submission): array
    {
        if ($submission !== null) {
            return ['label' => 'Submitted', 'class' => 'bg-emerald-100 text-emerald-800'];
        }

        $due = $this->effectiveDueAt();
        if ($due !== null && now()->greaterThan($due)) {
            return ['label' => 'Overdue', 'class' => 'bg-red-100 text-red-800'];
        }

        return ['label' => 'Pending', 'class' => 'bg-sky-100 text-sky-800'];
    }

    public function effectiveDueAt(): ?\Carbon\Carbon
    {
        if ($this->due_at) {
            return $this->due_at;
        }
        if ($this->due_on) {
            return \App\Support\LmsDueDate::endOfDueDay($this->due_on->toDateString());
        }

        return null;
    }

    public function canStudentSubmit(Student $student, ?\Carbon\Carbon $at = null): bool
    {
        if ($this->submissions_closed) {
            return false;
        }
        if ($this->student_id !== null && (int) $this->student_id !== (int) $student->id) {
            return false;
        }

        $at = $at ?? now();
        $extension = $this->studentResubmitUntil($student);
        if ($extension !== null && $at->lte($extension)) {
            return true;
        }

        $due = $this->effectiveDueAt();
        if ($due === null || $at->lte($due)) {
            return true;
        }

        if (! $this->allow_late_submission) {
            return false;
        }
        if ($this->late_due_at !== null && $at->gt($this->late_due_at)) {
            return false;
        }

        return $this->allowedStudents()->where('students.id', $student->id)->exists();
    }

    /**
     * @return array{label: string, class: string}
     */
    public function studentStatusFor(?AssignmentSubmission $submission, Student $student): array
    {
        $canSubmit = $this->canStudentSubmit($student);
        $due = $this->effectiveDueAt();

        if ($this->submissions_closed) {
            return ['label' => 'Closed', 'class' => 'bg-slate-200 text-slate-700'];
        }

        if ($submission !== null) {
            if ($this->submissionIsGraded($submission)) {
                return ['label' => 'Graded', 'class' => 'bg-emerald-100 text-emerald-800'];
            }
            if ($submission->is_late) {
                return ['label' => 'Submitted (late)', 'class' => 'bg-amber-100 text-amber-900'];
            }

            return ['label' => 'Submitted', 'class' => 'bg-emerald-100 text-emerald-800'];
        }

        if ($due !== null && now()->greaterThan($due)) {
            if ($canSubmit) {
                return ['label' => 'Late allowed', 'class' => 'bg-amber-100 text-amber-900'];
            }

            return ['label' => 'Overdue', 'class' => 'bg-red-100 text-red-800'];
        }

        return ['label' => 'Pending', 'class' => 'bg-sky-100 text-sky-800'];
    }

    public function studentCanDeleteSubmission(?AssignmentSubmission $submission, Student $student): bool
    {
        if ($submission === null || $this->submissions_closed) {
            return false;
        }

        if ($this->canStudentSubmit($student)) {
            return true;
        }

        return ! $this->submissionIsGraded($submission);
    }
}
