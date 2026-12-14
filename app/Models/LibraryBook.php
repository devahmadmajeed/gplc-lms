<?php

namespace App\Models;

use App\Support\StoredPublicPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LibraryBook extends Model
{
    public const LOCATION_PHYSICAL = 'physical';

    public const LOCATION_ONLINE = 'online';

    public const LOCATION_FILE = 'file';

    public const AVAILABILITY_AVAILABLE = 'available';

    public const AVAILABILITY_ON_HOLD = 'on_hold';

    public const AVAILABILITY_ALLOCATED = 'allocated';

    protected $fillable = [
        'institute_id',
        'library_brand',
        'library_category_id',
        'sr_no',
        'title',
        'title_remainder',
        'publish_year',
        'publisher',
        'artist_name',
        'location_type',
        'location_value',
        'file_path',
        'availability_status',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'publish_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LibraryCategory::class, 'library_category_id');
    }

    public function holds(): HasMany
    {
        return $this->hasMany(LibraryHold::class);
    }

    public function activeHold(): HasOne
    {
        return $this->hasOne(LibraryHold::class)
            ->whereIn('status', [LibraryHold::STATUS_PENDING, LibraryHold::STATUS_ALLOCATED])
            ->latestOfMany('requested_at');
    }

    public function isPhysical(): bool
    {
        return $this->location_type === self::LOCATION_PHYSICAL;
    }

    public function isOnline(): bool
    {
        return $this->location_type === self::LOCATION_ONLINE;
    }

    public function isFile(): bool
    {
        return $this->location_type === self::LOCATION_FILE;
    }

    public function isDigital(): bool
    {
        return $this->isOnline() || $this->isFile();
    }

    public function isAvailableForHold(): bool
    {
        return $this->is_active
            && $this->isPhysical()
            && $this->availability_status === self::AVAILABILITY_AVAILABLE;
    }

    public function fileUrl(): ?string
    {
        if (! $this->isFile() || blank($this->file_path)) {
            return null;
        }

        return stored_public_url($this->file_path);
    }

    /**
     * URL to open the book resource in a new window (no forced download).
     */
    public function openUrl(): ?string
    {
        return $this->fileUrl() ?? $this->onlineUrl();
    }

    public function fileDisplayName(): ?string
    {
        if (blank($this->file_path)) {
            return null;
        }

        $relative = StoredPublicPath::diskRelative($this->file_path);
        if ($relative === null || $relative === '') {
            return null;
        }

        $name = basename($relative);

        return $name !== '' ? $name : null;
    }

    public function hasDownloadableFile(): bool
    {
        return $this->fileUrl() !== null;
    }

    public function isPdfUpload(): bool
    {
        if (! $this->isFile()) {
            return false;
        }

        $name = strtolower((string) $this->fileDisplayName());

        return $name !== '' && str_ends_with($name, '.pdf');
    }

    public function isDocUpload(): bool
    {
        if (! $this->isFile()) {
            return false;
        }

        $name = strtolower((string) $this->fileDisplayName());

        return $name !== '' && (str_ends_with($name, '.doc') || str_ends_with($name, '.docx'));
    }

    /**
     * URL suitable for embedding the first page of a PDF (upload or direct PDF link).
     */
    public function previewPdfUrl(): ?string
    {
        if ($this->isPdfUpload()) {
            return $this->fileUrl();
        }

        $url = $this->onlineUrl();
        if ($url !== null && preg_match('/\.pdf(?:$|[?#])/i', $url)) {
            return $url;
        }

        return null;
    }

    public function coverInitials(): string
    {
        $title = trim((string) $this->title);
        if ($title === '') {
            return 'BK';
        }

        $parts = preg_split('/\s+/u', $title) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'BK';
    }

    public function locationTypeLabel(): string
    {
        return match ($this->location_type) {
            self::LOCATION_ONLINE => 'Link',
            self::LOCATION_FILE => 'Online',
            default => 'Shelf',
        };
    }

    public function displayTitle(): string
    {
        $remainder = trim((string) $this->title_remainder);

        return $remainder === ''
            ? $this->title
            : $this->title.' — '.$remainder;
    }

    public function onlineUrl(): ?string
    {
        if (! $this->isOnline()) {
            return null;
        }

        $url = trim($this->location_value);
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * Assign Sr No automatically within one library brand: newest book = 1.
     * Not editable from the frontend. Caller should hold a lock/transaction.
     */
    public static function renumberForInstitute(int $instituteId, ?string $libraryBrand = null): void
    {
        $brands = $libraryBrand !== null
            ? [\App\Support\LibraryBrand::normalize($libraryBrand)]
            : \App\Support\LibraryBrand::all();

        foreach ($brands as $brand) {
            static::renumberForInstituteBrand($instituteId, $brand);
        }
    }

    public static function renumberForInstituteBrand(int $instituteId, string $libraryBrand): void
    {
        $brand = \App\Support\LibraryBrand::normalize($libraryBrand);

        $allIds = static::query()
            ->where('institute_id', $instituteId)
            ->where('library_brand', $brand)
            ->orderByDesc('id')
            ->pluck('id');

        foreach ($allIds as $id) {
            static::query()->whereKey($id)->update(['sr_no' => '__tmp_'.$id]);
        }

        $activeIds = static::query()
            ->where('institute_id', $instituteId)
            ->where('library_brand', $brand)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->pluck('id');

        $sr = 1;
        foreach ($activeIds as $id) {
            static::query()->whereKey($id)->update(['sr_no' => (string) $sr]);
            $sr++;
        }

        $inactiveIds = static::query()
            ->where('institute_id', $instituteId)
            ->where('library_brand', $brand)
            ->where('is_active', false)
            ->pluck('id');

        foreach ($inactiveIds as $id) {
            static::query()->whereKey($id)->update(['sr_no' => '__off_'.$id]);
        }
    }

    /**
     * @param  Builder<LibraryBook>  $query
     * @return Builder<LibraryBook>
     */
    public function scopeForInstitute(Builder $query, int $instituteId): Builder
    {
        return $query->where('institute_id', $instituteId);
    }

    /**
     * @param  Builder<LibraryBook>  $query
     * @return Builder<LibraryBook>
     */
    public function scopeForBrand(Builder $query, string $brand): Builder
    {
        return $query->where('library_brand', $brand);
    }

    /**
     * @param  Builder<LibraryBook>  $query
     * @return Builder<LibraryBook>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Catalog order: Sr No ascending (1 = newest), then title.
     *
     * @param  Builder<LibraryBook>  $query
     * @return Builder<LibraryBook>
     */
    public function scopeOrderedForCatalog(Builder $query): Builder
    {
        $driver = $query->getConnection()->getDriverName();
        $numericSr = $driver === 'sqlite'
            ? 'CAST(sr_no AS INTEGER)'
            : 'CAST(sr_no AS UNSIGNED)';

        return $query
            ->orderByRaw($numericSr)
            ->orderBy('sr_no')
            ->orderBy('title')
            ->orderBy('id');
    }

    /** Portal label — never expose stock counts or internal statuses. */
    public function portalAvailabilityLabel(): string
    {
        if ($this->isDigital() || $this->isAvailableForHold()) {
            return 'Available';
        }

        return 'Unavailable right now';
    }
}
