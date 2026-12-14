<?php

namespace App\Models;

use App\Support\StoredPublicPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    public const TYPE_STUDENTS = 'students';

    public const TYPE_TEACHERS = 'teachers';

    protected $fillable = [
        'institute_id',
        'title',
        'type',
        'body',
        'link_url',
        'image_path',
        'pdf_path',
        'published_at',
        'expires_at',
        'is_active',
        'created_by_user_id',
    ];

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_STUDENTS => 'Students',
            self::TYPE_TEACHERS => 'Teachers',
        ];
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'announcement_batch')->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function imageUrl(): ?string
    {
        if (! filled($this->image_path)) {
            return null;
        }

        return StoredPublicPath::url($this->image_path);
    }

    public function pdfUrl(): ?string
    {
        if (! filled($this->pdf_path)) {
            return null;
        }

        return StoredPublicPath::url($this->pdf_path);
    }

    public function attachmentKind(): ?string
    {
        if (filled($this->pdf_path)) {
            return 'pdf';
        }

        if (filled($this->image_path)) {
            return 'image';
        }

        return null;
    }

    public function attachmentUrl(): ?string
    {
        return $this->pdfUrl() ?? $this->imageUrl();
    }

    public function hasAttachment(): bool
    {
        return $this->attachmentKind() !== null;
    }

    public function isAlwaysVisible(): bool
    {
        return $this->published_at === null && $this->expires_at === null;
    }

    public function scopeVisibleOnPortal($query, ?\Carbon\CarbonInterface $now = null)
    {
        $now = $now ?? now();

        return $query->where(function ($q) use ($now): void {
            $q->where(function ($inner): void {
                $inner->whereNull('published_at')->whereNull('expires_at');
            })->orWhere(function ($inner) use ($now): void {
                $inner->where(function ($pub) use ($now): void {
                    $pub->whereNull('published_at')->orWhere('published_at', '<=', $now);
                })->where(function ($exp) use ($now): void {
                    $exp->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })->where(function ($sched): void {
                    $sched->whereNotNull('published_at')->orWhereNotNull('expires_at');
                });
            });
        });
    }

    public function hasLink(): bool
    {
        return filled($this->link_url);
    }

    public function hasDisplayContent(): bool
    {
        return filled($this->body) || filled($this->link_url) || filled($this->image_path) || filled($this->pdf_path);
    }
}
