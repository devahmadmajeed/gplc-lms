<?php

namespace App\Http\Controllers\Lms\Portal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\ResolvesLibraryBrand;
use App\Models\LibraryBook;
use App\Models\LibraryHold;
use App\Support\LibraryBookSearch;
use App\Support\LibraryBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LibraryCatalogController extends Controller
{
    use ResolvesDefaultInstitute;
    use ResolvesLibraryBrand;

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $user = $request->user();
        $routePrefix = $this->routePrefix($request);

        if (! $request->filled('library')) {
            return $this->brandChooser($institute, $routePrefix);
        }

        $libraryBrand = $this->libraryBrand($request);
        $q = trim((string) $request->query('q', ''));
        $locationType = (string) $request->query('location_type', '');

        $query = LibraryBook::query()
            ->forInstitute((int) $institute->id)
            ->forBrand($libraryBrand)
            ->active()
            ->orderedForCatalog();

        LibraryBookSearch::apply($query, $q);

        if (in_array($locationType, [
            LibraryBook::LOCATION_PHYSICAL,
            LibraryBook::LOCATION_ONLINE,
            LibraryBook::LOCATION_FILE,
        ], true)) {
            $query->where('location_type', $locationType);
        }

        $books = $query->paginate(40)->withQueryString();

        $myActiveHolds = LibraryHold::query()
            ->forInstitute((int) $institute->id)
            ->where('requester_user_id', $user->id)
            ->active()
            ->whereHas('book', fn ($bookQuery) => $bookQuery->forBrand($libraryBrand))
            ->with('book')
            ->orderByDesc('requested_at')
            ->get()
            ->keyBy('library_book_id');

        return view('lms.portal.library.index', compact(
            'books',
            'q',
            'locationType',
            'myActiveHolds',
            'routePrefix',
            'libraryBrand',
        ));
    }

    public function requestHold(Request $request, LibraryBook $book): RedirectResponse
    {
        $institute = $this->defaultInstitute();
        abort_unless((int) $book->institute_id === (int) $institute->id, 404);
        abort_unless($book->is_active, 404);

        $user = $request->user();
        $libraryBrand = LibraryBrand::normalize($book->library_brand);

        if (! $book->isPhysical()) {
            throw ValidationException::withMessages([
                'book' => $book->isFile()
                    ? 'Uploaded books cannot be placed on hold. Download the file instead.'
                    : 'Online resources cannot be placed on hold. Open the link instead.',
            ]);
        }

        DB::transaction(function () use ($book, $user, $institute): void {
            $locked = LibraryBook::query()->whereKey($book->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isAvailableForHold()) {
                throw ValidationException::withMessages([
                    'book' => 'This copy is not available for hold.',
                ]);
            }

            $existing = LibraryHold::query()
                ->where('library_book_id', $locked->id)
                ->active()
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'book' => 'This copy already has an active hold.',
                ]);
            }

            LibraryHold::query()->create([
                'institute_id' => $institute->id,
                'library_book_id' => $locked->id,
                'requester_user_id' => $user->id,
                'requester_role' => $user->role,
                'status' => LibraryHold::STATUS_PENDING,
                'requested_at' => now(),
            ]);

            $locked->availability_status = LibraryBook::AVAILABILITY_ON_HOLD;
            $locked->save();
        });

        return redirect()
            ->route($this->routePrefix($request).'.library.index', ['library' => $libraryBrand])
            ->with('status', 'Hold requested. A librarian will allocate the book when ready.');
    }

    public function cancelHold(Request $request, LibraryHold $hold): RedirectResponse
    {
        $institute = $this->defaultInstitute();
        $user = $request->user();

        abort_unless((int) $hold->institute_id === (int) $institute->id, 404);
        abort_unless((int) $hold->requester_user_id === (int) $user->id, 403);

        if (! $hold->isCancellable()) {
            throw ValidationException::withMessages([
                'hold' => 'Only pending holds can be cancelled.',
            ]);
        }

        $hold->loadMissing('book');
        $libraryBrand = LibraryBrand::normalize($hold->book?->library_brand);

        DB::transaction(function () use ($hold): void {
            $book = LibraryBook::query()->whereKey($hold->library_book_id)->lockForUpdate()->firstOrFail();

            $hold->status = LibraryHold::STATUS_CANCELLED;
            $hold->save();

            if ($book->availability_status === LibraryBook::AVAILABILITY_ON_HOLD) {
                $book->availability_status = LibraryBook::AVAILABILITY_AVAILABLE;
                $book->save();
            }
        });

        return redirect()
            ->route($this->routePrefix($request).'.library.index', ['library' => $libraryBrand])
            ->with('status', 'Hold cancelled.');
    }

    private function brandChooser($institute, string $routePrefix): View
    {
        $instituteId = (int) $institute->id;
        $brandStats = [];

        foreach (LibraryBrand::all() as $brand) {
            $booksBase = LibraryBook::query()
                ->forInstitute($instituteId)
                ->forBrand($brand)
                ->active();

            $brandStats[$brand] = [
                'total' => (clone $booksBase)->count(),
                'shelf' => (clone $booksBase)->where('location_type', LibraryBook::LOCATION_PHYSICAL)->count(),
                'online' => (clone $booksBase)->where('location_type', LibraryBook::LOCATION_ONLINE)->count(),
                'files' => (clone $booksBase)->where('location_type', LibraryBook::LOCATION_FILE)->count(),
                'logoUrl' => LibraryBrand::logoUrl($institute, $brand),
                'label' => LibraryBrand::label($brand),
                'shortLabel' => LibraryBrand::shortLabel($brand),
            ];
        }

        return view('lms.portal.library.choose', compact('institute', 'brandStats', 'routePrefix'));
    }

    private function routePrefix(Request $request): string
    {
        return $request->user()?->isTeacher() ? 'teacher' : 'student';
    }
}
