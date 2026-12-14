<?php

namespace App\Support;

use App\Models\Batch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class StudentRosterFilter
{
    public static function parseGender(Request $request): ?string
    {
        $gender = strtolower(trim((string) $request->query('gender', '')));

        return in_array($gender, ['male', 'female'], true) ? $gender : null;
    }

    public static function genderInputValue(Request $request): string
    {
        return self::parseGender($request) ?? '';
    }

    public static function applyGender(Builder $query, ?string $gender): void
    {
        if ($gender !== null) {
            $query->where('gender', $gender);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function requestFilterParams(Request $request): array
    {
        return array_filter([
            'q' => trim((string) $request->query('q', '')) ?: null,
            'gender' => self::genderInputValue($request) ?: null,
            'batch_id' => $request->filled('batch_id') ? $request->integer('batch_id') : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return Collection<int, Batch>
     */
    public static function batchesForInstitute(int $instituteId): Collection
    {
        return Batch::forDropdown($instituteId);
    }

    /**
     * @return array{
     *     batchId: ?int,
     *     batchesForFilter: Collection<int, Batch>,
     *     filterBatch: ?Batch,
     *     gender: string,
     *     q: string,
     *     filterQueryParams: array<string, mixed>,
     * }
     */
    public static function buildContext(Request $request, int $instituteId): array
    {
        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        $batchesForFilter = self::batchesForInstitute($instituteId);

        if ($batchId !== null && $batchesForFilter->firstWhere('id', $batchId) === null) {
            $batchId = null;
        }

        $filterBatch = $batchId ? $batchesForFilter->firstWhere('id', $batchId) : null;
        $q = trim((string) $request->query('q', ''));

        return [
            'batchId' => $batchId,
            'batchesForFilter' => $batchesForFilter,
            'filterBatch' => $filterBatch,
            'gender' => self::genderInputValue($request),
            'q' => $q,
            'filterQueryParams' => self::requestFilterParams($request),
        ];
    }

    public static function applySection(Builder $query, ?int $batchId): void
    {
        if ($batchId !== null) {
            $query->whereHas('currentEnrollment', fn ($enrollment) => $enrollment->where('batch_id', $batchId));
        }
    }
}
