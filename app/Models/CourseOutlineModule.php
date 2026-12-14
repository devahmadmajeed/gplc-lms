<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseOutlineModule extends Model
{
    protected $fillable = [
        'course_outline_topic_id',
        'title',
        'week_number',
        'pdf_path',
        'pptx_path',
        'video_url',
        'notes',
        'sort_order',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(CourseOutlineTopic::class, 'course_outline_topic_id');
    }
}
