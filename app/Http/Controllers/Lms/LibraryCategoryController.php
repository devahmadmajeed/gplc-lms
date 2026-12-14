<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\ResolvesLibraryBrand;
use App\Models\LibraryCategory;
use App\Support\LibraryBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryCategoryController extends Controller
{
    use ResolvesDefaultInstitute;
    use ResolvesLibraryBrand;

    public function store(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $libraryBrand = $this->libraryBrand($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:128',
                Rule::unique('library_categories', 'name')->where(
                    fn ($q) => $q->where('institute_id', $instituteId)->where('library_brand', $libraryBrand)
                ),
            ],
        ]);

        LibraryCategory::query()->create([
            'institute_id' => $instituteId,
            'library_brand' => $libraryBrand,
            'name' => trim($validated['name']),
        ]);

        return back()->with('status', 'Category added to '.LibraryBrand::label($libraryBrand).'.');
    }

    public function destroy(Request $request, LibraryCategory $category): RedirectResponse
    {
        abort_unless((int) $category->institute_id === (int) $this->defaultInstitute()->id, 404);

        if ($category->books()->exists()) {
            return back()->withErrors([
                'category' => 'Cannot delete a category that is assigned to books. Reassign or clear those books first.',
            ]);
        }

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }
}
