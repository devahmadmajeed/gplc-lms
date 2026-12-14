<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): RedirectResponse
    {
        return redirect()->route('batches.index')->withFragment('years');
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('batches.index')->withFragment('years');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:128'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $institute = $this->defaultInstitute();
        $isCurrent = $request->boolean('is_current');

        if ($isCurrent) {
            AcademicYear::query()->where('institute_id', $institute->id)->update(['is_current' => false]);
        }

        AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => $validated['title'],
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'is_current' => $isCurrent,
        ]);

        return redirect()->route('batches.index')->withFragment('years')->with('status', 'Academic year created.');
    }

    public function edit(AcademicYear $academicYear): View
    {
        $this->assertSameInstitute($academicYear);

        return view('lms.academic.years.edit', compact('academicYear'));
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $this->assertSameInstitute($academicYear);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:128'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $isCurrent = $request->boolean('is_current');

        if ($isCurrent) {
            AcademicYear::query()
                ->where('institute_id', $academicYear->institute_id)
                ->where('id', '!=', $academicYear->id)
                ->update(['is_current' => false]);
        }

        $academicYear->update([
            'title' => $validated['title'],
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'is_current' => $isCurrent,
        ]);

        return redirect()->route('batches.index')->withFragment('years')->with('status', 'Academic year updated.');
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        $this->assertSameInstitute($academicYear);

        if ($academicYear->batches()->exists()) {
            return redirect()
                ->route('batches.index')
                ->withFragment('years')
                ->withErrors(['delete' => 'Cannot delete a year that still has batches. Move or delete those batches first.']);
        }

        $academicYear->delete();

        return redirect()->route('batches.index')->withFragment('years')->with('status', 'Academic year deleted.');
    }

    private function assertSameInstitute(AcademicYear $academicYear): void
    {
        abort_unless(
            (int) $academicYear->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }
}
