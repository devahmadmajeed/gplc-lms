<?php

namespace App\Models;

use App\Support\RomanNumeral;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'institute_id',
        'academic_level_id',
        'name',
        'code',
        'sort_order',
    ];

    /** Show “Quantitative Reasoning-||” as “Quantitative Reasoning-Ⅱ”. */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): string => RomanNumeral::readable((string) $value),
        );
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_subjects')
            ->withPivot(['teacher_name', 'teacher_user_id', 'teacher_2_user_id'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}
