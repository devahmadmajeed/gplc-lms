<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\ResolvesLibraryBrand;
use App\Models\LibraryBook;
use App\Models\LibraryHold;
use App\Support\LibraryBrand;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LibraryHoldController extends Controller
{
    use ResolvesDefaultInstitute;
    use ResolvesLibraryBrand;

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $libraryBrand = $this->libraryBrand($request);
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'allocated', 'all'], true)) {
            $status = 'pending';
        }

        $query = LibraryHold::query()
            ->forInstitute((int) $institute->id)
            ->whereHas('book', fn ($q) => $q->where('library_brand', $libraryBrand))
            ->with(['book', 'requester', 'allocatedBy'])
            ->orderByDesc('requested_at');

        if ($status === 'pending') {
            $query->where('status', LibraryHold::STATUS_PENDING);
        } elseif ($status === 'allocated') {
            $query->where('status', LibraryHold::STATUS_ALLOCATED);
        } else {
            $query->whereIn('status', [
                LibraryHold::STATUS_PENDING,
                LibraryHold::STATUS_ALLOCATED,
                LibraryHold::STATUS_RETURNED,
                LibraryHold::STATUS_CANCELLED,
            ]);
        }

        $holds = $query->paginate(40)->withQueryString();
        $brandCounts = [
            LibraryBrand::PREMIER => LibraryBook::query()
                ->forInstitute((int) $institute->id)
                ->forBrand(LibraryBrand::PREMIER)
                ->active()
                ->count(),
            LibraryBrand::GLOBAL => LibraryBook::query()
                ->forInstitute((int) $institute->id)
                ->forBrand(LibraryBrand::GLOBAL)
                ->active()
                ->count(),
        ];

        return view('lms.library.holds.index', compact(
            'institute',
            'libraryBrand',
            'brandCounts',
            'holds',
            'status',
        ));
    }

    public function allocate(Request $request, LibraryHold $hold): RedirectResponse
    {
        $this->assertHold($hold);

        if (! $hold->isPending()) {
            throw ValidationException::withMessages([
                'hold' => 'Only pending holds can be allocated.',
            ]);
        }

        $data = $request->validate([
            'due_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $dueAt = filled($data['due_at'] ?? null)
            ? Carbon::parse($data['due_at'])->endOfDay()
            : now()->addDays(14)->endOfDay();

        DB::transaction(function () use ($hold, $dueAt, $data): void {
            $book = LibraryBook::query()->whereKey($hold->library_book_id)->lockForUpdate()->firstOrFail();

            $hold->status = LibraryHold::STATUS_ALLOCATED;
            $hold->allocated_at = now();
            $hold->due_at = $dueAt;
            $hold->allocated_by_user_id = auth()->id();
            if (filled($data['notes'] ?? null)) {
                $hold->notes = trim((string) $data['notes']);
            }
            $hold->save();

            $book->availability_status = LibraryBook::AVAILABILITY_ALLOCATED;
            $book->save();
        });

        $hold->loadMissing('book');

        return redirect()
            ->to(library_route('holds.index', [
                'library' => LibraryBrand::normalize($hold->book?->library_brand),
                'status' => 'allocated',
            ]))
            ->with('status', 'Hold allocated.');
    }

    public function returnBook(Request $request, LibraryHold $hold): RedirectResponse
    {
        $this->assertHold($hold);

        if (! $hold->isAllocated()) {
            throw ValidationException::withMessages([
                'hold' => 'Only allocated holds can be returned.',
            ]);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($hold, $data): void {
            $book = LibraryBook::query()->whereKey($hold->library_book_id)->lockForUpdate()->firstOrFail();

            $hold->status = LibraryHold::STATUS_RETURNED;
            $hold->returned_at = now();
            if (filled($data['notes'] ?? null)) {
                $hold->notes = trim((string) (($hold->notes ? $hold->notes."\n" : '').$data['notes']));
            }
            $hold->save();

            $book->availability_status = LibraryBook::AVAILABILITY_AVAILABLE;
            $book->save();
        });

        $hold->loadMissing('book');

        return redirect()
            ->to(library_route('holds.index', [
                'library' => LibraryBrand::normalize($hold->book?->library_brand),
                'status' => 'pending',
            ]))
            ->with('status', 'Book returned to catalog.');
    }

    private function assertHold(LibraryHold $hold): void
    {
        abort_unless((int) $hold->institute_id === (int) $this->defaultInstitute()->id, 404);
    }
}
