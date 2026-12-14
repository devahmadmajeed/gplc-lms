<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseOutlineTopic extends Model
{
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_INCOMPLETE = 'incomplete';

    protected $fillable = [
        'course_outline_id',
        'title',
        'week_number',
        'sort_order',
        'completion_status',
        'incomplete_reason',
    ];

    public function isCompleted(): bool
    {
        return $this->completion_status === self::STATUS_COMPLETED;
    }

    public function isIncomplete(): bool
    {
        return $this->completion_status === self::STATUS_INCOMPLETE;
    }

    /** @return 'completed'|'incomplete'|'pending' */
    public function completionUiState(): string
    {
        if ($this->isCompleted()) {
            return 'completed';
        }
        if ($this->isIncomplete()) {
            return 'incomplete';
        }

        return 'pending';
    }

    public function outline(): BelongsTo
    {
        return $this->belongsTo(CourseOutline::class, 'course_outline_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseOutlineModule::class)
            ->orderBy('week_number')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
