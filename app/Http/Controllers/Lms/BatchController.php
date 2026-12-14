<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BatchController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        // Avoid joins here — they break withCount('activeEnrollments') and can hide sections.
        $batches = Batch::sortForPicker(
            Batch::query()
                ->where('institute_id', $instituteId)
                ->with(['academicLevel', 'academicYear'])
                ->withCount(['activeEnrollments'])
                ->get()
        );

        $yearGroups = $this->groupBatchesByYear($batches);

        $years = AcademicYear::query()
            ->where('institute_id', $instituteId)
            ->orderBy('starts_on')
            ->orderBy('title')
            ->get();

        $levels = AcademicLevel::query()
            ->where('institute_id', $instituteId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('lms.batches.index', [
            'yearGroups' => $yearGroups,
            'totalBatches' => $batches->count(),
            'years' => $years,
            'levels' => $levels,
        ]);
    }

    /**
     * Hierarchy: Academic year → flat section rows with semester shown inline.
     *
     * @param  Collection<int, Batch>  $batches
     * @return list<array{
     *     year: ?AcademicYear,
     *     year_key: string,
     *     title: string,
     *     is_current: bool,
     *     batch_count: int,
     *     student_count: int,
     *     batches: Collection<int, Batch>
     * }>
     */
    private function groupBatchesByYear(Collection $batches): array
    {
        $groups = [];

        foreach ($batches->groupBy(fn (Batch $b) => (string) ($b->academic_year_id ?? 'none')) as $yearKey => $yearBatches) {
            /** @var Collection<int, Batch> $yearBatches */
            $year = $yearBatches->first()?->academicYear;
            // Keep semester → section order inside the year block.
            $ordered = Batch::sortForPicker($yearBatches);

            $groups[] = [
                'year' => $year,
                'year_key' => (string) $yearKey,
                'title' => $year !== null
                    ? Batch::formatAcademicYearTitleForDisplay((string) $year->title)
                    : 'No academic year',
                'is_current' => (bool) ($year?->is_current),
                'batch_count' => $ordered->count(),
                'student_count' => (int) $ordered->sum('active_enrollments_count'),
                'batches' => $ordered->values(),
                'year_starts_on' => $year?->starts_on?->format('Y-m-d') ?? '9999-99-99',
                'year_title' => (string) ($year?->title ?? ''),
            ];
        }

        usort($groups, static function (array $a, array $b): int {
            $cmp = strcmp((string) $a['year_starts_on'], (string) $b['year_starts_on']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) $a['year_title'], (string) $b['year_title']);
        });

        return $groups;
    }

    public function create(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $years = AcademicYear::query()->where('institute_id', $instituteId)->orderByDesc('starts_on')->get();
        $levels = AcademicLevel::query()->where('institute_id', $instituteId)->orderBy('sort_order')->orderBy('name')->get();

        return view('lms.batches.create', compact('years', 'levels'));
    }

    public function store(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        $this->mergeEmptySemesterDates($request);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_term' => ['required', 'string', 'in:spring,fall'],
            'academic_level_id' => ['required', 'integer', 'exists:academic_levels,id'],
            'name' => ['required', 'string', 'max:128'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'semester_starts_on' => ['nullable', 'date'],
            'semester_mid_term_on' => ['nullable', 'date'],
            'semester_ends_on' => ['nullable', 'date'],
        ]);

        $this->assertSemesterDateOrder($validated);

        $this->assertYearAndLevelBelongToInstitute(
            (int) $validated['academic_year_id'],
            (int) $validated['academic_level_id'],
            (int) $institute->id
        );

        Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $validated['academic_year_id'],
            'semester_term' => $validated['semester_term'],
            'academic_level_id' => $validated['academic_level_id'],
            'name' => $validated['name'],
            'max_students' => $validated['max_students'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'semester_starts_on' => $validated['semester_starts_on'] ?? null,
            'semester_mid_term_on' => $validated['semester_mid_term_on'] ?? null,
            'semester_ends_on' => $validated['semester_ends_on'] ?? null,
        ]);

        return redirect()->route('batches.index')->with('status', 'Batch created.');
    }

    /**
     * Create multiple sections for one year + level (+ term) in one submit.
     */
    public function storeBulk(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        $this->mergeEmptySemesterDates($request);

        $validated = $request->validate([
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($q) => $q->where('institute_id', $institute->id)),
            ],
            'semester_term' => ['required', 'string', 'in:spring,fall'],
            'academic_level_id' => [
                'required',
                'integer',
                Rule::exists('academic_levels', 'id')->where(fn ($q) => $q->where('institute_id', $institute->id)),
            ],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.name' => ['required', 'string', 'max:128'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'semester_starts_on' => ['nullable', 'date'],
            'semester_mid_term_on' => ['nullable', 'date'],
            'semester_ends_on' => ['nullable', 'date'],
        ]);

        $this->assertSemesterDateOrder($validated);

        $created = 0;
        $isActive = $request->boolean('is_active', true);

        DB::transaction(function () use ($validated, $institute, $isActive, &$created): void {
            foreach ($validated['sections'] as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                Batch::query()->create([
                    'institute_id' => $institute->id,
                    'academic_year_id' => $validated['academic_year_id'],
                    'semester_term' => $validated['semester_term'],
                    'academic_level_id' => $validated['academic_level_id'],
                    'name' => $name,
                    'max_students' => $validated['max_students'] ?? null,
                    'is_active' => $isActive,
                    'semester_starts_on' => $validated['semester_starts_on'] ?? null,
                    'semester_mid_term_on' => $validated['semester_mid_term_on'] ?? null,
                    'semester_ends_on' => $validated['semester_ends_on'] ?? null,
                ]);
                $created++;
            }
        });

        $status = $created === 1
            ? 'Section created.'
            : $created.' sections created.';

        return redirect()->route('batches.index')->with('status', $status);
    }

    public function edit(Batch $batch): View
    {
        $this->assertSameInstitute($batch);

        $instituteId = $this->defaultInstitute()->id;
        $years = AcademicYear::query()->where('institute_id', $instituteId)->orderByDesc('starts_on')->get();
        $levels = AcademicLevel::query()->where('institute_id', $instituteId)->orderBy('sort_order')->orderBy('name')->get();

        return view('lms.batches.edit', compact('batch', 'years', 'levels'));
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $this->assertSameInstitute($batch);

        $this->mergeEmptySemesterDates($request);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_term' => ['nullable', 'string', 'in:spring,fall'],
            'academic_level_id' => ['required', 'integer', 'exists:academic_levels,id'],
            'name' => ['required', 'string', 'max:128'],
            'max_students' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'semester_starts_on' => ['nullable', 'date'],
            'semester_mid_term_on' => ['nullable', 'date'],
            'semester_ends_on' => ['nullable', 'date'],
        ]);

        $this->assertSemesterDateOrder($validated);

        $this->assertYearAndLevelBelongToInstitute(
            (int) $validated['academic_year_id'],
            (int) $validated['academic_level_id'],
            (int) $batch->institute_id
        );

        $semesterTerm = in_array($validated['semester_term'] ?? '', ['spring', 'fall'], true)
            ? $validated['semester_term']
            : null;

        $batch->update([
            'academic_year_id' => $validated['academic_year_id'],
            'semester_term' => $semesterTerm,
            'academic_level_id' => $validated['academic_level_id'],
            'name' => $validated['name'],
            'max_students' => $validated['max_students'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'semester_starts_on' => $validated['semester_starts_on'] ?? null,
            'semester_mid_term_on' => $validated['semester_mid_term_on'] ?? null,
            'semester_ends_on' => $validated['semester_ends_on'] ?? null,
        ]);

        return redirect()->route('batches.index')->with('status', 'Batch updated.');
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $this->assertSameInstitute($batch);

        if ($batch->activeEnrollments()->exists()) {
            return redirect()
                ->route('batches.index')
                ->withErrors(['delete' => 'Cannot delete a batch that still has active students. Transfer or withdraw them first.']);
        }

        $batch->delete();

        return redirect()->route('batches.index')->with('status', 'Batch deleted.');
    }

    private function assertSameInstitute(Batch $batch): void
    {
        abort_unless(
            (int) $batch->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }

    private function assertYearAndLevelBelongToInstitute(int $yearId, int $levelId, int $instituteId): void
    {
        $yearOk = AcademicYear::query()->where('id', $yearId)->where('institute_id', $instituteId)->exists();
        $levelOk = AcademicLevel::query()->where('id', $levelId)->where('institute_id', $instituteId)->exists();
        abort_unless($yearOk && $levelOk, 404);
    }

    private function mergeEmptySemesterDates(Request $request): void
    {
        foreach (['semester_starts_on', 'semester_mid_term_on', 'semester_ends_on'] as $key) {
            if (! $request->filled($key)) {
                $request->merge([$key => null]);
            }
        }
    }

    /** @param  array<string, mixed>  $validated */
    private function assertSemesterDateOrder(array $validated): void
    {
        $start = ! empty($validated['semester_starts_on'])
            ? Carbon::parse($validated['semester_starts_on'])->startOfDay()
            : null;
        $mid = ! empty($validated['semester_mid_term_on'])
            ? Carbon::parse($validated['semester_mid_term_on'])->startOfDay()
            : null;
        $end = ! empty($validated['semester_ends_on'])
            ? Carbon::parse($validated['semester_ends_on'])->startOfDay()
            : null;

        if ($start !== null && $end !== null && $end->lt($start)) {
            throw ValidationException::withMessages([
                'semester_ends_on' => 'Semester end date must be on or after the semester start date.',
            ]);
        }
        if ($start !== null && $mid !== null && $mid->lt($start)) {
            throw ValidationException::withMessages([
                'semester_mid_term_on' => 'Mid-term date must be on or after the semester start date.',
            ]);
        }
        if ($mid !== null && $end !== null && $end->lt($mid)) {
            throw ValidationException::withMessages([
                'semester_ends_on' => 'Semester end date must be on or after the mid-term date.',
            ]);
        }
    }
}
