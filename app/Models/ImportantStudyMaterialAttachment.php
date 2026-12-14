<?php

namespace App\Models;

use App\Support\StoredPublicPath;
use App\Support\YoutubeVideo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportantStudyMaterialAttachment extends Model
{
    public const KIND_PDF = 'pdf';

    public const KIND_DOCUMENT = 'document';

    public const KIND_JPG = 'jpg';

    public const KIND_PNG = 'png';

    public const KIND_PPTX = 'pptx';

    public const KIND_VIDEO = 'video';

    protected $fillable = [
        'important_study_material_id',
        'kind',
        'title',
        'file_path',
        'original_name',
        'video_url',
        'youtube_video_id',
        'sort_order',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(ImportantStudyMaterial::class, 'important_study_material_id');
    }

    public function isVideo(): bool
    {
        return $this->kind === self::KIND_VIDEO;
    }

    public function isImage(): bool
    {
        return in_array($this->kind, [self::KIND_JPG, self::KIND_PNG], true);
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

        if ($this->isVideo()) {
            return 'Video lecture';
        }

        return match ($this->kind) {
            self::KIND_PDF => 'PDF',
            self::KIND_PPTX => 'Presentation',
            self::KIND_JPG, self::KIND_PNG => 'Image',
            default => 'Document',
        };
    }

    public function youtubeThumbnailUrl(): ?string
    {
        if (! filled($this->youtube_video_id)) {
            return null;
        }

        return YoutubeVideo::thumbnailUrl($this->youtube_video_id);
    }

    public function youtubeEmbedUrl(): ?string
    {
        if (! filled($this->youtube_video_id)) {
            return null;
        }

        return YoutubeVideo::embedUrl($this->youtube_video_id);
    }
}
