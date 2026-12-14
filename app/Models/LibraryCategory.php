<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryCategory extends Model
{
    protected $fillable = [
        'institute_id',
        'library_brand',
        'name',
    ];

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function books(): HasMany
    {
        return $this->hasMany(LibraryBook::class);
    }

    /**
     * @param  Builder<LibraryCategory>  $query
     * @return Builder<LibraryCategory>
     */
    public function scopeForInstitute(Builder $query, int $instituteId): Builder
    {
        return $query->where('institute_id', $instituteId);
    }

    /**
     * @param  Builder<LibraryCategory>  $query
     * @return Builder<LibraryCategory>
     */
    public function scopeForBrand(Builder $query, string $brand): Builder
    {
        return $query->where('library_brand', $brand);
    }

    /**
     * @param  Builder<LibraryCategory>  $query
     * @return Builder<LibraryCategory>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name')->orderBy('id');
    }
}
