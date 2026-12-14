<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\ResolvesLibraryBrand;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Support\LibraryBookSearch;
use App\Support\LibraryBrand;
use App\Support\StoredPublicPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LibraryBookController extends Controller
{
    use ResolvesDefaultInstitute;
    use ResolvesLibraryBrand;

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $libraryBrand = $this->libraryBrand($request);
        $q = trim((string) $request->query('q', ''));
        $locationType = (string) $request->query('location_type', '');
        $availability = (string) $request->query('availability', '');
        $categoryId = $request->query('category_id');
        $activeFilter = (string) $request->query('active', 'active');
        if (! in_array($activeFilter, ['active', 'deactivated', 'all'], true)) {
            $activeFilter = 'active';
        }

        $query = LibraryBook::query()
            ->with('category')
            ->forInstitute((int) $institute->id)
            ->forBrand($libraryBrand)
            ->orderedForCatalog();

        LibraryBookSearch::apply($query, $q);

        if ($activeFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($activeFilter === 'deactivated') {
            $query->where('is_active', false);
        }

        if (in_array($locationType, [
            LibraryBook::LOCATION_PHYSICAL,
            LibraryBook::LOCATION_ONLINE,
            LibraryBook::LOCATION_FILE,
        ], true)) {
            $query->where('location_type', $locationType);
        }

        if (in_array($availability, [
            LibraryBook::AVAILABILITY_AVAILABLE,
            LibraryBook::AVAILABILITY_ON_HOLD,
            LibraryBook::AVAILABILITY_ALLOCATED,
        ], true)) {
            $query->where('availability_status', $availability);
        }

        if (filled($categoryId) && ctype_digit((string) $categoryId)) {
            $query->where('library_category_id', (int) $categoryId);
        }

        $books = $query->paginate(40)->withQueryString();
        $categories = $this->categoriesForBrand((int) $institute->id, $libraryBrand);
        $brandCounts = $this->brandCounts((int) $institute->id);

        return view('lms.library.books.index', compact(
            'institute',
            'libraryBrand',
            'brandCounts',
            'books',
            'q',
            'locationType',
            'availability',
            'categories',
            'categoryId',
            'activeFilter',
        ));
    }

    public function create(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $libraryBrand = $this->libraryBrand($request);
        $categories = $this->categoriesForBrand((int) $institute->id, $libraryBrand);
        $brandCounts = $this->brandCounts((int) $institute->id);

        return view('lms.library.books.create', compact(
            'institute',
            'libraryBrand',
            'brandCounts',
            'categories',
        ));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $institute = $this->defaultInstitute();
        $libraryBrand = $this->libraryBrand($request);
        $booksData = $this->validatedBooks($request, $libraryBrand);

        $created = DB::transaction(function () use ($institute, $libraryBrand, $booksData): array {
            LibraryBook::query()
                ->forInstitute((int) $institute->id)
                ->forBrand($libraryBrand)
                ->lockForUpdate()
                ->get();

            $createdBooks = [];
            foreach ($booksData as $data) {
                $quantity = max(1, (int) ($data['quantity'] ?? 1));
                $uploadedFile = $data['uploaded_file'] ?? null;
                unset($data['quantity'], $data['uploaded_file']);

                if ($data['location_type'] === LibraryBook::LOCATION_FILE) {
                    $quantity = 1;
                }

                $storedFilePath = null;
                if ($uploadedFile instanceof UploadedFile) {
                    $storedFilePath = StoredPublicPath::store($uploadedFile, 'library/books');
                }

                for ($i = 0; $i < $quantity; $i++) {
                    $filePath = $storedFilePath;
                    if ($i > 0 && $storedFilePath !== null) {
                        $filePath = StoredPublicPath::duplicate($storedFilePath, 'library/books');
                    }

                    $book = new LibraryBook(array_merge($data, [
                        'institute_id' => $institute->id,
                        'library_brand' => $libraryBrand,
                        'file_path' => $filePath,
                        // Temporary unique value until renumberForInstituteBrand runs.
                        'sr_no' => '__new_'.uniqid('', true),
                        'availability_status' => LibraryBook::AVAILABILITY_AVAILABLE,
                        'is_active' => true,
                    ]));
                    $book->save();
                    $createdBooks[] = $book;
                }
            }

            LibraryBook::renumberForInstituteBrand((int) $institute->id, $libraryBrand);

            foreach ($createdBooks as $index => $book) {
                $createdBooks[$index] = $book->fresh();
            }

            return $createdBooks;
        });

        $count = count($created);

        $message = $count === 1
            ? 'Book added to the catalog.'
            : "{$count} books added to the catalog.";

        $redirectTo = library_route('books.index', $this->withLibraryQuery($libraryBrand));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'redirect' => $redirectTo,
                'book_ids' => collect($created)->pluck('id')->values()->all(),
            ]);
        }

        return redirect()
            ->to($redirectTo)
            ->with('status', $message);
    }

    public function show(Request $request, LibraryBook $book): View
    {
        $this->assertBook($book);
        $libraryBrand = LibraryBrand::normalize($book->library_brand);
        $book->load([
            'category',
            'holds' => fn ($q) => $q->latest('requested_at')->limit(20),
            'holds.requester',
        ]);
        $institute = $this->defaultInstitute();
        $categories = $this->categoriesForBrand((int) $institute->id, $libraryBrand);
        $brandCounts = $this->brandCounts((int) $institute->id);

        return view('lms.library.books.show', compact(
            'institute',
            'libraryBrand',
            'brandCounts',
            'book',
            'categories',
        ));
    }

    public function edit(LibraryBook $book): RedirectResponse
    {
        $this->assertBook($book);

        return redirect()->to(library_route('books.show', [
            $book,
            'library' => LibraryBrand::normalize($book->library_brand),
        ]));
    }

    public function update(Request $request, LibraryBook $book): RedirectResponse|JsonResponse
    {
        $this->assertBook($book);
        $libraryBrand = LibraryBrand::normalize($book->library_brand);
        $data = $this->validated($request, $libraryBrand);
        $previousFilePath = $book->file_path;

        if (in_array($data['location_type'], [LibraryBook::LOCATION_ONLINE, LibraryBook::LOCATION_FILE], true)) {
            $data['availability_status'] = LibraryBook::AVAILABILITY_AVAILABLE;
        }

        if ($data['location_type'] === LibraryBook::LOCATION_FILE) {
            if ($request->hasFile('file')) {
                $data['file_path'] = StoredPublicPath::store($request->file('file'), 'library/books');
            } elseif (blank($previousFilePath)) {
                throw ValidationException::withMessages([
                    'file' => 'Please upload a PDF or Word document for upload-type books.',
                ]);
            }
        } else {
            $data['file_path'] = null;
        }

        $book->fill($data);
        $book->save();

        if (filled($previousFilePath) && $previousFilePath !== $book->file_path) {
            StoredPublicPath::delete($previousFilePath);
        }

        $redirectTo = library_route('books.show', [$book, 'library' => $libraryBrand]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => 'Book updated.',
                'redirect' => $redirectTo,
            ]);
        }

        return redirect()
            ->to($redirectTo)
            ->with('status', 'Book updated.');
    }

    public function destroy(LibraryBook $book): RedirectResponse
    {
        $this->assertBook($book);
        $libraryBrand = LibraryBrand::normalize($book->library_brand);

        if (! $book->is_active) {
            return redirect()
                ->to(library_route('books.index', $this->withLibraryQuery($libraryBrand, ['active' => 'deactivated'])))
                ->with('status', 'This book is already deactivated.');
        }

        if ($book->holds()->active()->exists()) {
            return redirect()
                ->to(library_route('books.show', [$book, 'library' => $libraryBrand]))
                ->with('status', 'Cannot deactivate a book with an active hold. Return or cancel the hold first.');
        }

        $instituteId = (int) $this->defaultInstitute()->id;

        DB::transaction(function () use ($book, $instituteId, $libraryBrand): void {
            $book->is_active = false;
            $book->save();

            LibraryBook::query()
                ->forInstitute($instituteId)
                ->forBrand($libraryBrand)
                ->lockForUpdate()
                ->get();

            LibraryBook::renumberForInstituteBrand($instituteId, $libraryBrand);
        });

        return redirect()
            ->to(library_route('books.index', $this->withLibraryQuery($libraryBrand, ['active' => 'deactivated'])))
            ->with('status', 'Book deactivated. You can view it under Deactivated.');
    }

    public function forceDestroy(LibraryBook $book): RedirectResponse
    {
        $this->assertBook($book);
        $libraryBrand = LibraryBrand::normalize($book->library_brand);

        if ($book->holds()->active()->exists()) {
            return redirect()
                ->to(library_route('books.show', [$book, 'library' => $libraryBrand]))
                ->with('status', 'Cannot delete a book with an active hold. Return or cancel the hold first.');
        }

        $instituteId = (int) $this->defaultInstitute()->id;
        $wasActive = (bool) $book->is_active;

        DB::transaction(function () use ($book, $instituteId, $libraryBrand): void {
            $filePath = $book->file_path;
            $book->delete();

            if (filled($filePath)) {
                StoredPublicPath::delete($filePath);
            }

            LibraryBook::query()
                ->forInstitute($instituteId)
                ->forBrand($libraryBrand)
                ->lockForUpdate()
                ->get();

            LibraryBook::renumberForInstituteBrand($instituteId, $libraryBrand);
        });

        return redirect()
            ->to(library_route(
                'books.index',
                $this->withLibraryQuery($libraryBrand, $wasActive ? [] : ['active' => 'deactivated'])
            ))
            ->with('status', 'Book deleted permanently.');
    }

    public function restore(LibraryBook $book): RedirectResponse
    {
        $this->assertBook($book);
        $libraryBrand = LibraryBrand::normalize($book->library_brand);

        if ($book->is_active) {
            return redirect()
                ->to(library_route('books.index', $this->withLibraryQuery($libraryBrand)))
                ->with('status', 'This book is already active.');
        }

        $instituteId = (int) $this->defaultInstitute()->id;

        DB::transaction(function () use ($book, $instituteId, $libraryBrand): void {
            $book->is_active = true;
            $book->save();

            LibraryBook::query()
                ->forInstitute($instituteId)
                ->forBrand($libraryBrand)
                ->lockForUpdate()
                ->get();

            LibraryBook::renumberForInstituteBrand($instituteId, $libraryBrand);
        });

        return redirect()
            ->to(library_route('books.index', $this->withLibraryQuery($libraryBrand)))
            ->with('status', 'Book restored to the active catalog.');
    }

    public function assignCategory(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $libraryBrand = $this->libraryBrand($request);

        $data = $request->validate([
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer', 'distinct'],
            'library_category_id' => [
                'nullable',
                Rule::exists('library_categories', 'id')->where(
                    fn ($q) => $q->where('institute_id', $instituteId)->where('library_brand', $libraryBrand)
                ),
            ],
        ]);

        $categoryId = filled($data['library_category_id'] ?? null) ? (int) $data['library_category_id'] : null;
        $bookIds = array_values(array_unique(array_map('intval', $data['book_ids'])));

        $updated = LibraryBook::query()
            ->forInstitute($instituteId)
            ->forBrand($libraryBrand)
            ->whereIn('id', $bookIds)
            ->update(['library_category_id' => $categoryId]);

        $message = $updated === 1
            ? 'Category assigned to 1 book.'
            : "Category assigned to {$updated} books.";

        return redirect()
            ->to(library_route('books.index', $this->withLibraryQuery($libraryBrand, $request->only([
                'q', 'active', 'category_id', 'location_type', 'availability',
            ]))))
            ->with('status', $message);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validatedBooks(Request $request, string $libraryBrand): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $locationTypes = [
            LibraryBook::LOCATION_PHYSICAL,
            LibraryBook::LOCATION_ONLINE,
            LibraryBook::LOCATION_FILE,
        ];

        if (! $request->has('books') && $request->filled('title')) {
            $request->merge([
                'books' => [[
                    'title' => $request->input('title'),
                    'title_remainder' => $request->input('title_remainder'),
                    'publish_year' => $request->input('publish_year'),
                    'publisher' => $request->input('publisher'),
                    'artist_name' => $request->input('artist_name'),
                    'location_type' => $request->input('location_type'),
                    'location_value' => $request->input('location_value'),
                    'library_category_id' => $request->input('library_category_id'),
                    'quantity' => $request->input('quantity', 1),
                ]],
            ]);
        }

        $request->validate([
            'books' => ['required', 'array', 'min:1'],
            'books.*.title' => ['required', 'string', 'max:255'],
            'books.*.title_remainder' => ['nullable', 'string', 'max:255'],
            'books.*.publish_year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'books.*.publisher' => ['nullable', 'string', 'max:255'],
            'books.*.artist_name' => ['nullable', 'string', 'max:255'],
            'books.*.location_type' => ['nullable', Rule::in($locationTypes)],
            'books.*.location_value' => ['nullable', 'string', 'max:2048'],
            'books.*.file' => ['nullable', 'file', 'mimes:pdf,doc,docx'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx'],
            'books.*.library_category_id' => [
                'nullable',
                Rule::exists('library_categories', 'id')->where(
                    fn ($q) => $q->where('institute_id', $instituteId)->where('library_brand', $libraryBrand)
                ),
            ],
            'books.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $normalized = [];
        foreach (array_values($request->input('books', [])) as $index => $row) {
            $locationValue = filled($row['location_value'] ?? null) ? trim((string) $row['location_value']) : '';
            $categoryId = filled($row['library_category_id'] ?? null) ? (int) $row['library_category_id'] : null;
            $locationType = (string) ($row['location_type'] ?? LibraryBook::LOCATION_PHYSICAL);
            $uploadedFile = $request->file("books.{$index}.file");
            if (! $uploadedFile instanceof UploadedFile && $index === 0 && $request->hasFile('file')) {
                $uploadedFile = $request->file('file');
            }

            if ($locationType === LibraryBook::LOCATION_FILE) {
                $locationValue = '';
                if (! $uploadedFile instanceof UploadedFile) {
                    throw ValidationException::withMessages([
                        "books.{$index}.file" => 'Please upload a PDF or Word document for upload-type books.',
                    ]);
                }
            }

            $data = [
                'title' => trim((string) ($row['title'] ?? '')),
                'title_remainder' => filled($row['title_remainder'] ?? null) ? trim((string) $row['title_remainder']) : null,
                'publish_year' => filled($row['publish_year'] ?? null) ? (int) $row['publish_year'] : null,
                'publisher' => filled($row['publisher'] ?? null) ? trim((string) $row['publisher']) : null,
                'artist_name' => filled($row['artist_name'] ?? null) ? trim((string) $row['artist_name']) : null,
                'location_type' => $locationType,
                'location_value' => $locationValue,
                'library_category_id' => $categoryId,
                'quantity' => $locationType === LibraryBook::LOCATION_FILE
                    ? 1
                    : max(1, (int) ($row['quantity'] ?? 1)),
                'is_active' => true,
                'uploaded_file' => $uploadedFile instanceof UploadedFile ? $uploadedFile : null,
            ];

            if ($data['location_type'] === LibraryBook::LOCATION_ONLINE
                && $locationValue !== ''
                && ! preg_match('#^https?://#i', $locationValue)) {
                $request->validate([
                    "books.{$index}.location_value" => ['url'],
                ], [
                    "books.{$index}.location_value.url" => 'Online location must be a valid http or https URL.',
                ]);
            }

            $normalized[] = $data;
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $libraryBrand): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $locationTypes = [
            LibraryBook::LOCATION_PHYSICAL,
            LibraryBook::LOCATION_ONLINE,
            LibraryBook::LOCATION_FILE,
        ];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_remainder' => ['nullable', 'string', 'max:255'],
            'publish_year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'artist_name' => ['nullable', 'string', 'max:255'],
            'location_type' => ['nullable', Rule::in($locationTypes)],
            'location_value' => ['nullable', 'string', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx'],
            'library_category_id' => [
                'nullable',
                Rule::exists('library_categories', 'id')->where(
                    fn ($q) => $q->where('institute_id', $instituteId)->where('library_brand', $libraryBrand)
                ),
            ],
        ]);

        $data['title'] = trim($data['title']);
        $data['title_remainder'] = filled($data['title_remainder'] ?? null) ? trim((string) $data['title_remainder']) : null;
        $data['publisher'] = filled($data['publisher'] ?? null) ? trim((string) $data['publisher']) : null;
        $data['artist_name'] = filled($data['artist_name'] ?? null) ? trim((string) $data['artist_name']) : null;
        $data['location_type'] = (string) ($data['location_type'] ?? LibraryBook::LOCATION_PHYSICAL);
        $data['location_value'] = filled($data['location_value'] ?? null) ? trim((string) $data['location_value']) : '';
        $data['library_category_id'] = filled($data['library_category_id'] ?? null) ? (int) $data['library_category_id'] : null;

        if ($data['location_type'] === LibraryBook::LOCATION_FILE) {
            $data['location_value'] = '';
        }

        if ($data['location_type'] === LibraryBook::LOCATION_ONLINE
            && $data['location_value'] !== ''
            && ! preg_match('#^https?://#i', $data['location_value'])) {
            $request->validate([
                'location_value' => ['url'],
            ], [
                'location_value.url' => 'Online location must be a valid http or https URL.',
            ]);
        }

        unset($data['file']);

        return $data;
    }

    /**
     * @return \Illuminate\Support\Collection<int, LibraryCategory>
     */
    private function categoriesForBrand(int $instituteId, string $libraryBrand)
    {
        return LibraryCategory::query()
            ->forInstitute($instituteId)
            ->forBrand($libraryBrand)
            ->ordered()
            ->get();
    }

    /**
     * @return array<string, int>
     */
    private function brandCounts(int $instituteId): array
    {
        $counts = LibraryBook::query()
            ->forInstitute($instituteId)
            ->active()
            ->selectRaw('library_brand, COUNT(*) as aggregate')
            ->groupBy('library_brand')
            ->pluck('aggregate', 'library_brand');

        return [
            LibraryBrand::PREMIER => (int) ($counts[LibraryBrand::PREMIER] ?? 0),
            LibraryBrand::GLOBAL => (int) ($counts[LibraryBrand::GLOBAL] ?? 0),
        ];
    }

    private function assertBook(LibraryBook $book): void
    {
        abort_unless((int) $book->institute_id === (int) $this->defaultInstitute()->id, 404);
    }
}
