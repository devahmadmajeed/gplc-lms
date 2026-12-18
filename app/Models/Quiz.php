<?php

namespace App\Models;

use App\Support\MarkDisplay;
use App\Support\StoredPublicPath;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Quiz extends Model
{
    public const GRADING_PERCENTAGE = Assignment::GRADING_PERCENTAGE;

    public const GRADING_MARKS = Assignment::GRADING_MARKS;

    public const GRADING_PFMD = Assignment::GRADING_PFMD;

    public const RESOURCE_FILE = 'file';

    public const RESOURCE_LINK = 'link';

    protected $fillable = [
        'batch_id',
        'created_by_user_id',
        'subject_id',
        'student_id',
        'title',
        'scheduled_at',
        'instructions',
        'resource_mode',
        'link_url',
        'pdf_path',
        'grading_scheme',
        'max_marks',
        'allow_late_submission',
        'late_due_at',
        'submissions_closed',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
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
        return $this->hasMany(QuizSubmission::class);
    }

    public function feedbackMessages(): HasMany
    {
        return $this->hasMany(QuizFeedbackMessage::class);
    }

    public function allowedStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'quiz_allowed_students')
            ->withPivot('resubmit_until')
            ->withTimestamps();
    }

    public function scopeForTeacher(Builder $query, int $teacherUserId): Builder
    {
        return $query
            ->where(function ($ownership) use ($teacherUserId): void {
                $ownership->where('quizzes.created_by_user_id', $teacherUserId)
                    ->orWhereNull('quizzes.created_by_user_id');
            })
            ->whereExists(function ($sub) use ($teacherUserId): void {
                $sub->select(DB::raw(1))
                    ->from('batch_subjects')
                    ->whereColumn('batch_subjects.batch_id', 'quizzes.batch_id')
                    ->where(function ($teacherMatch) use ($teacherUserId): void {
                        $teacherMatch->where('batch_subjects.teacher_user_id', $teacherUserId)
                            ->orWhere('batch_subjects.teacher_2_user_id', $teacherUserId);
                    })
                    ->where(function ($subjectMatch): void {
                        $subjectMatch->whereNull('quizzes.subject_id')
                            ->orWhereColumn('batch_subjects.subject_id', 'quizzes.subject_id');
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

    public function usesFileResource(): bool
    {
        return ($this->resource_mode ?? self::RESOURCE_FILE) !== self::RESOURCE_LINK;
    }

    public function usesLinkResource(): bool
    {
        return ($this->resource_mode ?? self::RESOURCE_FILE) === self::RESOURCE_LINK;
    }

    public function resourceUrl(): ?string
    {
        if ($this->usesLinkResource() && filled($this->link_url)) {
            return (string) $this->link_url;
        }

        return $this->pdf_path ? StoredPublicPath::url($this->pdf_path) : null;
    }

    public static function gradingSchemeOptions(): array
    {
        return Assignment::gradingSchemeOptions();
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

    public function submissionIsGraded(?QuizSubmission $submission): bool
    {
        if ($submission === null) {
            return false;
        }

        if ($this->usesPfmdGrading()) {
            return filled($submission->grade_label);
        }

        return $submission->marks !== null;
    }

    public function formatSubmissionGrade(?QuizSubmission $submission): ?string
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

        $obtained = MarkDisplay::format($submission->marks);
        if ($this->max_marks !== null) {
            return $obtained.'/'.MarkDisplay::format($this->max_marks);
        }

        return $obtained;
    }

    /**
     * @return array{label: string, class: string}
     */
    public function rosterStatusFor(?QuizSubmission $submission): array
    {
        if ($submission !== null) {
            return ['label' => 'Submitted', 'class' => 'bg-emerald-100 text-emerald-800'];
        }

        $due = $this->scheduled_at;
        if ($due !== null && now()->greaterThan($due)) {
            return ['label' => 'Overdue', 'class' => 'bg-red-100 text-red-800'];
        }

        return ['label' => 'Pending', 'class' => 'bg-sky-100 text-sky-800'];
    }

    public function studentResubmitUntil(Student $student): ?Carbon
    {
        $allowed = $this->allowedStudents()->where('students.id', $student->id)->first();
        if ($allowed?->pivot?->resubmit_until === null) {
            return null;
        }

        return Carbon::parse($allowed->pivot->resubmit_until);
    }

    /**
     * @return array{label: string, class: string}
     */
    public function studentStatusFor(?QuizSubmission $submission, Student $student): array
    {
        $canSubmit = $this->canStudentSubmit($student);
        $due = $this->scheduled_at;

        if ($this->submissions_closed) {
            return ['label' => 'Closed', 'class' => 'bg-slate-200 text-slate-700'];
        }

        if ($submission !== null) {
            if ($this->submissionIsGraded($submission)) {
                return ['label' => 'Graded', 'class' => 'bg-emerald-100 text-emerald-800'];
            }
            if ($this->scheduled_at !== null
                && $submission->submitted_at !== null
                && $submission->submitted_at->gt($this->scheduled_at)) {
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

    public function canStudentSubmit(Student $student, ?Carbon $at = null): bool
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

        $due = $this->scheduled_at;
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
}
