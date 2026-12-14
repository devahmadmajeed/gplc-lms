<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicLevel;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $subjects = Subject::query()
            ->with('academicLevel')
            ->where('institute_id', $instituteId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $levels = AcademicLevel::query()
            ->where('institute_id', $instituteId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        /** @var Collection<string, Collection<int, Subject>> $grouped */
        $grouped = collect();

        foreach ($levels as $level) {
            $levelSubjects = $subjects->where('academic_level_id', $level->id)->values();
            if ($levelSubjects->isNotEmpty()) {
                $grouped->put('level:'.$level->id, $levelSubjects);
            }
        }

        $unassigned = $subjects->whereNull('academic_level_id')->values();
        if ($unassigned->isNotEmpty()) {
            $grouped->put('unassigned', $unassigned);
        }

        // Any orphaned level ids (deleted level with nullOnDelete should not happen; defensive)
        foreach ($subjects->groupBy(fn (Subject $s) => $s->academic_level_id) as $levelId => $rows) {
            if ($levelId === null || $levels->has((int) $levelId)) {
                continue;
            }
            $key = 'level:'.$levelId;
            if (! $grouped->has($key)) {
                $grouped->put($key, $rows->values());
            }
        }

        return view('lms.academic.subjects.index', [
            'groupedSubjects' => $grouped,
            'levels' => $levels,
            'totalSubjects' => $subjects->count(),
        ]);
    }

    public function create(): View
    {
        return view('lms.academic.subjects.create', [
            'levels' => $this->levelsForInstitute(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;

        $validated = $request->validate([
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.name' => ['required', 'string', 'max:128'],
            'subjects.*.code' => ['nullable', 'string', 'max:32'],
            'subjects.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'subjects.*.academic_level_id' => [
                'nullable',
                'integer',
                Rule::exists('academic_levels', 'id')->where(fn ($q) => $q->where('institute_id', $instituteId)),
            ],
        ]);

        $created = 0;

        DB::transaction(function () use ($validated, $instituteId, &$created): void {
            foreach ($validated['subjects'] as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                Subject::query()->create([
                    'institute_id' => $instituteId,
                    'academic_level_id' => $row['academic_level_id'] ?? null,
                    'name' => $name,
                    'code' => isset($row['code']) && trim((string) $row['code']) !== ''
                        ? trim((string) $row['code'])
                        : null,
                    'sort_order' => $row['sort_order'] ?? 0,
                ]);
                $created++;
            }
        });

        $status = $created === 1
            ? 'Subject created.'
            : $created.' subjects created.';

        return redirect()->route('academic.subjects.index')->with('status', $status);
    }

    public function edit(Subject $subject): View
    {
        $this->assertSameInstitute($subject);

        return view('lms.academic.subjects.edit', [
            'subject' => $subject,
            'levels' => $this->levelsForInstitute(),
        ]);
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $this->assertSameInstitute($subject);

        $instituteId = $this->defaultInstitute()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'code' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'academic_level_id' => [
                'nullable',
                'integer',
                Rule::exists('academic_levels', 'id')->where(fn ($q) => $q->where('institute_id', $instituteId)),
            ],
        ]);

        $subject->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'academic_level_id' => $validated['academic_level_id'] ?? null,
        ]);

        return redirect()->route('academic.subjects.index')->with('status', 'Subject updated.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $this->assertSameInstitute($subject);

        if ($subject->batches()->exists()) {
            return redirect()
                ->route('academic.subjects.index')
                ->withErrors(['delete' => 'Detach this subject from all batches before deleting.']);
        }

        $subject->delete();

        return redirect()->route('academic.subjects.index')->with('status', 'Subject deleted.');
    }

    /**
     * @return Collection<int, AcademicLevel>
     */
    private function levelsForInstitute(): Collection
    {
        return AcademicLevel::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function assertSameInstitute(Subject $subject): void
    {
        abort_unless(
            (int) $subject->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }
}
