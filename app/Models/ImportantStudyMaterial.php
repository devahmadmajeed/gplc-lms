<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportantStudyMaterial extends Model
{
    protected $fillable = [
        'batch_id',
        'subject_id',
        'teacher_user_id',
        'source_important_study_material_id',
        'sort_order',
    ];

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

    public function sourceMaterial(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_important_study_material_id');
    }

    public function mirrors(): HasMany
    {
        return $this->hasMany(self::class, 'source_important_study_material_id');
    }

    public function isMirror(): bool
    {
        return $this->source_important_study_material_id !== null;
    }

    public function contentMaterial(): self
    {
        if ($this->source_important_study_material_id === null) {
            return $this;
        }

        $this->loadMissing('sourceMaterial');

        return $this->sourceMaterial ?? $this;
    }

    public function sharedAttachments(): HasMany
    {
        return $this->contentMaterial()->attachments();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ImportantStudyMaterialAttachment::class)->orderBy('sort_order')->orderBy('id');
    }

    public function hasAttachments(): bool
    {
        return $this->contentMaterial()->attachments()->exists();
    }
}
