<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseFeedbackSubmission extends Model
{
    protected $fillable = [
        'institute_id',
        'assignment_id',
        'student_id',
        'batch_id',
        'subject_id',
        'teacher_user_id',
        'teacher_2_user_id',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CourseFeedbackAssignment::class, 'assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function teacher2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_2_user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CourseFeedbackAnswer::class, 'submission_id');
    }
}
