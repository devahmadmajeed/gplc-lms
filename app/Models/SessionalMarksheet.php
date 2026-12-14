<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessionalMarksheet extends Model
{
    public const FINAL_OWNER_ID = 0;

    protected $fillable = [
        'institute_id',
        'batch_id',
        'subject_id',
        'owner_teacher_user_id',
        'is_final',
        'finalized_at',
        'finalized_by_user_id',
        'created_by_user_id',
        'date_from',
        'date_to',
        'total_assignment_1',
        'total_assignment_2',
        'total_quiz_1',
        'total_quiz_2',
        'total_presentation',
        'total_mid_term',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'is_final' => 'boolean',
            'finalized_at' => 'datetime',
            'owner_teacher_user_id' => 'integer',
            'total_assignment_1' => 'decimal:2',
            'total_assignment_2' => 'decimal:2',
            'total_quiz_1' => 'decimal:2',
            'total_quiz_2' => 'decimal:2',
            'total_presentation' => 'decimal:2',
            'total_mid_term' => 'decimal:2',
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

    public function entries(): HasMany
    {
        return $this->hasMany(SessionalMarksheetEntry::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function ownerTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_teacher_user_id');
    }

    public function isFinalSheet(): bool
    {
        return (bool) $this->is_final || (int) $this->owner_teacher_user_id === self::FINAL_OWNER_ID;
    }
}
