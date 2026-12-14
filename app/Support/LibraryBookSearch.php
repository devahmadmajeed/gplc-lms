<?php

namespace App\Support;

use App\Models\LibraryBook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fast LIKE search for library catalog (escaped wildcards, no Scout).
 */
final class LibraryBookSearch
{
    public const MIN_LENGTH = 1;

    public static function trimmed(string $q): string
    {
        return trim($q);
    }

    public static function isQueryable(string $q): bool
    {
        return mb_strlen(self::trimmed($q)) >= self::MIN_LENGTH;
    }

    public static function likePattern(string $q): string
    {
        return '%'.addcslashes(self::trimmed($q), '%_\\').'%';
    }

    /**
     * @param  Builder<LibraryBook>  $query
     * @return Builder<LibraryBook>
     */
    public static function apply(Builder $query, string $q): Builder
    {
        if (! self::isQueryable($q)) {
            return $query;
        }

        $like = self::likePattern($q);
        $trimmed = self::trimmed($q);

        return $query->where(function (Builder $w) use ($like, $trimmed): void {
            $w->where('sr_no', 'like', $like)
                ->orWhere('title', 'like', $like)
                ->orWhere('title_remainder', 'like', $like)
                ->orWhere('artist_name', 'like', $like)
                ->orWhere('publisher', 'like', $like)
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like));

            if (ctype_digit($trimmed) && (int) $trimmed >= 1000 && (int) $trimmed <= 9999) {
                $w->orWhere('publish_year', (int) $trimmed);
            }
        });
    }
}
