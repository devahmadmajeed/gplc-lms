<?php

namespace App\Models;

use App\Support\StoredPublicPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseOutlineAttachment extends Model
{
    public const KIND_PDF = 'pdf';

    public const KIND_DOCUMENT = 'document';

    public const KIND_JPG = 'jpg';

    public const KIND_PPTX = 'pptx';

    protected $fillable = [
        'course_outline_id',
        'kind',
        'title',
        'file_path',
        'original_name',
        'sort_order',
    ];

    public function outline(): BelongsTo
    {
        return $this->belongsTo(CourseOutline::class, 'course_outline_id');
    }

    public function isImage(): bool
    {
        return $this->kind === self::KIND_JPG;
    }

    public function isPdf(): bool
    {
        return $this->kind === self::KIND_PDF;
    }

    public function isPptx(): bool
    {
        return $this->kind === self::KIND_PPTX;
    }

    public function fileUrl(): ?string
    {
        if (! filled($this->file_path)) {
            return null;
        }

        return StoredPublicPath::url($this->file_path);
    }

    public function displayName(): string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        if (filled($this->original_name)) {
            return $this->original_name;
        }

        return match ($this->kind) {
            self::KIND_PDF => 'PDF',
            self::KIND_PPTX => 'Presentation',
            self::KIND_JPG => 'Image',
            default => 'Document',
        };
    }
}
