<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseOutline extends Model
{
    protected $fillable = [
        'batch_id',
        'subject_id',
        'teacher_user_id',
        'source_course_outline_id',
        'book_title',
        'book_pdf_path',
        'book_reference',
        'notes',
        'visible_to_students',
    ];

    protected function casts(): array
    {
        return [
            'visible_to_students' => 'boolean',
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

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function sourceOutline(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_course_outline_id');
    }

    public function mirrors(): HasMany
    {
        return $this->hasMany(self::class, 'source_course_outline_id');
    }

    public function isMirror(): bool
    {
        return $this->source_course_outline_id !== null;
    }

    public function contentOutline(): self
    {
        if ($this->source_course_outline_id === null) {
            return $this;
        }

        $this->loadMissing('sourceOutline');

        return $this->sourceOutline ?? $this;
    }

    public function sharedTopics(): HasMany
    {
        return $this->contentOutline()->topics();
    }

    public function topics(): HasMany
    {
        return $this->hasMany(CourseOutlineTopic::class)
            ->orderBy('week_number')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CourseOutlineAttachment::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function sharedAttachments(): HasMany
    {
        return $this->contentOutline()->attachments();
    }

    public function hasOutlineFiles(): bool
    {
        $content = $this->contentOutline();
        $content->loadMissing('attachments');

        return filled($content->book_pdf_path) || $content->attachments->isNotEmpty();
    }

    public function outlineFilesVisibleToStudents(): bool
    {
        return $this->hasOutlineFiles();
    }
}
