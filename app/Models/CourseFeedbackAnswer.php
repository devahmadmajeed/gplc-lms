<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseFeedbackAnswer extends Model
{
    protected $fillable = [
        'submission_id',
        'question_id',
        'choice',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(CourseFeedbackSubmission::class, 'submission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(CourseFeedbackQuestion::class, 'question_id');
    }
}
