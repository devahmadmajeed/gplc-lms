<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AcademicLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicLevelController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): RedirectResponse
    {
        return redirect()->route('batches.index')->withFragment('levels');
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('batches.index')->withFragment('levels');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
        ]);

        AcademicLevel::query()->create([
            'institute_id' => $this->defaultInstitute()->id,
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('batches.index')->withFragment('levels')->with('status', 'Level created.');
    }

    public function edit(AcademicLevel $academicLevel): View
    {
        $this->assertSameInstitute($academicLevel);

        return view('lms.academic.levels.edit', compact('academicLevel'));
    }

    public function update(Request $request, AcademicLevel $academicLevel): RedirectResponse
    {
        $this->assertSameInstitute($academicLevel);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
        ]);

        $academicLevel->update([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('batches.index')->withFragment('levels')->with('status', 'Level updated.');
    }

    public function destroy(AcademicLevel $academicLevel): RedirectResponse
    {
        $this->assertSameInstitute($academicLevel);

        if ($academicLevel->batches()->exists()) {
            return redirect()
                ->route('batches.index')
                ->withFragment('levels')
                ->withErrors(['delete' => 'Cannot delete a level that still has batches.']);
        }

        $academicLevel->delete();

        return redirect()->route('batches.index')->withFragment('levels')->with('status', 'Level deleted.');
    }

    private function assertSameInstitute(AcademicLevel $academicLevel): void
    {
        abort_unless(
            (int) $academicLevel->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }
}
