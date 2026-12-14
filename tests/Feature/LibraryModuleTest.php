<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryHold;
use App\Models\User;
use App\Support\PortalCredentials;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryModuleTest extends TestCase
{
    use RefreshDatabase;

    private function seedLms(): Institute
    {
        $this->seed(DatabaseSeeder::class);

        return Institute::query()->firstOrFail();
    }

    private function makePhysicalBook(Institute $institute, array $overrides = []): LibraryBook
    {
        return LibraryBook::query()->create(array_merge([
            'institute_id' => $institute->id,
            'library_brand' => 'premier',
            'sr_no' => 'PHY-'.uniqid(),
            'title' => 'Constitutional Law',
            'title_remainder' => 'An Introduction',
            'publish_year' => 2020,
            'publisher' => 'Legal Press',
            'artist_name' => 'A. Author',
            'location_type' => LibraryBook::LOCATION_PHYSICAL,
            'location_value' => 'Rack B-14 SECRET',
            'availability_status' => LibraryBook::AVAILABILITY_AVAILABLE,
            'is_active' => true,
        ], $overrides));
    }

    public function test_admin_and_librarian_can_crud_books_student_cannot(): void
    {
        $institute = $this->seedLms();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $librarian = User::factory()->librarian()->create(['name' => 'Lib User']);
        PortalCredentials::applyPassword($librarian, 'lib-pass-1');
        $librarian->save();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'title' => 'Admin Book',
                'title_remainder' => 'Vol 1',
                'publish_year' => 2019,
                'publisher' => 'Pub',
                'artist_name' => 'Artist',
                'location_type' => 'physical',
                'location_value' => 'Rack 1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $book = LibraryBook::query()->where('title', 'Admin Book')->firstOrFail();
        $this->assertSame((int) $institute->id, (int) $book->institute_id);
        $this->assertSame('1', $book->sr_no);

        // Newest-first Sr No: adding more books pushes the first book upward.
        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'books' => [
                    ['title' => 'Second Book', 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $this->assertSame('2', $book->fresh()->sr_no);
        $this->assertSame('1', LibraryBook::query()->where('title', 'Second Book')->value('sr_no'));

        LibraryBook::query()->where('title', 'Second Book')->delete();
        LibraryBook::renumberForInstitute((int) $institute->id);
        $this->assertSame('1', $book->fresh()->sr_no);

        // Sr No is auto-managed (newest = 1); shown read-only on edit, not on create.
        $this->actingAs($admin)
            ->get(route('library.books.create'))
            ->assertOk()
            ->assertSee('Add another book', false)
            ->assertSee('Qty', false)
            ->assertSee('Subtitle', false)
            ->assertSee('Manage categories', false)
            ->assertSee('Category', false)
            ->assertDontSee('>Active</th>', false)
            ->assertDontSee('name="sr_no"', false);

        $this->actingAs($admin)
            ->from(route('library.books.create'))
            ->post(route('library.categories.store'), ['name' => 'Law'])
            ->assertRedirect(route('library.books.create'))
            ->assertSessionHas('status');

        $category = LibraryCategory::query()->where('name', 'Law')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'books' => [
                    [
                        'title' => 'Categorized Book',
                        'library_category_id' => $category->id,
                        'location_type' => 'physical',
                        'location_value' => 'Rack C',
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $categorized = LibraryBook::query()->where('title', 'Categorized Book')->firstOrFail();
        $this->assertSame((int) $category->id, (int) $categorized->library_category_id);

        $this->actingAs($admin)
            ->from(route('library.books.create'))
            ->delete(route('library.categories.destroy', $category))
            ->assertRedirect(route('library.books.create'))
            ->assertSessionHasErrors('category');

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.books.index', ['library' => 'premier']))
            ->assertOk()
            ->assertSee('Admin Book', false)
            ->assertSee('Deactivate', false);

        $this->actingAs($librarian, 'librarian')
            ->delete(route('librarian.books.destroy', $categorized))
            ->assertRedirect(route('librarian.books.index', ['library' => 'premier', 'active' => 'deactivated']))
            ->assertSessionHas('status');

        $this->assertFalse($categorized->fresh()->is_active);

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.books.index', ['library' => 'premier', 'active' => 'deactivated']))
            ->assertOk()
            ->assertSee('Categorized Book', false)
            ->assertSee('Deactivated', false);

        $this->actingAs($librarian, 'librarian')
            ->post(route('librarian.books.restore', $categorized))
            ->assertRedirect(route('librarian.books.index', ['library' => 'premier']))
            ->assertSessionHas('status');

        $this->assertTrue($categorized->fresh()->is_active);

        $this->actingAs($librarian, 'librarian')
            ->delete(route('librarian.books.destroy', $categorized))
            ->assertRedirect(route('librarian.books.index', ['library' => 'premier', 'active' => 'deactivated']));

        $this->assertFalse($categorized->fresh()->is_active);

        $this->actingAs($librarian, 'librarian')
            ->delete(route('librarian.books.force-destroy', $categorized))
            ->assertRedirect(route('librarian.books.index', ['library' => 'premier', 'active' => 'deactivated']))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('library_books', ['id' => $categorized->id]);

        $this->actingAs($admin)
            ->from(route('library.books.create'))
            ->delete(route('library.categories.destroy', $category))
            ->assertRedirect(route('library.books.create'))
            ->assertSessionHas('status', 'Category deleted.');

        $this->assertDatabaseMissing('library_categories', ['id' => $category->id]);

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'books' => [
                    [
                        'title' => 'Bulk One',
                        'title_remainder' => '',
                        'publish_year' => 2020,
                        'publisher' => 'Pub',
                        'artist_name' => 'A',
                        'location_type' => 'physical',
                        'location_value' => 'Rack 2',
                        'quantity' => 1,
                    ],
                    [
                        'title' => 'Bulk Two',
                        'title_remainder' => 'Extra',
                        'publish_year' => 2021,
                        'publisher' => 'Pub',
                        'artist_name' => 'B',
                        'location_type' => 'online',
                        'location_value' => 'https://example.com/two.pdf',
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']))
            ->assertSessionHas('status');

        $bulkOne = LibraryBook::query()->where('title', 'Bulk One')->firstOrFail();
        $bulkTwo = LibraryBook::query()->where('title', 'Bulk Two')->firstOrFail();
        // Newest-first: Bulk Two (created last) = 1, Bulk One = 2, Admin Book = 3.
        $this->assertSame('2', $bulkOne->sr_no);
        $this->assertSame('1', $bulkTwo->sr_no);
        $this->assertSame('3', $book->fresh()->sr_no);

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'books' => [
                    [
                        'title' => 'Qty Copies',
                        'title_remainder' => '',
                        'publish_year' => 2022,
                        'publisher' => 'Pub',
                        'artist_name' => 'C',
                        'location_type' => 'physical',
                        'location_value' => 'Rack 3',
                        'quantity' => 3,
                    ],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $copies = LibraryBook::query()->where('title', 'Qty Copies')->orderBy('id')->get();
        $this->assertCount(3, $copies);
        // Created in id order; newest copy is Sr 1.
        $this->assertSame(['3', '2', '1'], $copies->pluck('sr_no')->all());
        $this->assertTrue($copies->every(fn (LibraryBook $copy): bool => $copy->is_active));

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'books' => [
                    [
                        'title' => 'Title Only Book',
                    ],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $titleOnly = LibraryBook::query()->where('title', 'Title Only Book')->firstOrFail();
        $this->assertSame('1', $titleOnly->sr_no);
        $this->assertSame('', $titleOnly->location_value);
        $this->assertSame(LibraryBook::LOCATION_PHYSICAL, $titleOnly->location_type);
        // Original first book is now the oldest (Sr 7).
        $this->assertSame('7', $book->fresh()->sr_no);

        $this->actingAs($librarian, 'librarian')
            ->put(route('librarian.books.update', $book), [
                'title' => 'Admin Book Updated',
                'title_remainder' => 'Vol 1',
                'publish_year' => 2019,
                'publisher' => 'Pub',
                'artist_name' => 'Artist',
                'location_type' => 'physical',
                'location_value' => 'Rack 2',
            ])
            ->assertRedirect(route('librarian.books.show', [$book, 'library' => 'premier']));

        $this->assertSame('Admin Book Updated', $book->fresh()->title);
        $this->assertSame('7', $book->fresh()->sr_no);

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.books.show', $book))
            ->assertOk()
            ->assertSee('Save changes', false)
            ->assertSee('Admin Book Updated', false);

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.books.edit', $book))
            ->assertRedirect(route('librarian.books.show', [$book, 'library' => 'premier']));

        $this->actingAs($admin)
            ->post(route('library.books.assign-category'), [
                'library' => 'premier',
                'book_ids' => [$book->id, $bulkOne->id],
                'library_category_id' => LibraryCategory::query()->create([
                    'institute_id' => $institute->id,
                    'library_brand' => 'premier',
                    'name' => 'Reference',
                ])->id,
            ])
            ->assertRedirect();

        $this->assertSame('Reference', $book->fresh()->category?->name);
        $this->assertSame('Reference', $bulkOne->fresh()->category?->name);

        auth('admin')->logout();
        auth('librarian')->logout();

        $this->actingAs($student)
            ->get(route('library.books.index', ['library' => 'premier']))
            ->assertRedirect(route('login'));
    }

    public function test_student_and_teacher_can_browse_catalog_and_download_uploaded_books(): void
    {
        $institute = $this->seedLms();
        $student = User::factory()->student()->create();
        $teacher = User::factory()->teacher()->create();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $physical = $this->makePhysicalBook($institute, ['title' => 'Shelf Title']);

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'library' => 'premier',
                'books' => [
                    [
                        'title' => 'Uploaded Textbook',
                        'location_type' => 'file',
                        'file' => \Illuminate\Http\UploadedFile::fake()->create('Constitution.pdf', 200, 'application/pdf'),
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $uploaded = LibraryBook::query()->where('title', 'Uploaded Textbook')->firstOrFail();
        $this->assertSame(LibraryBook::LOCATION_FILE, $uploaded->location_type);
        $this->assertNotEmpty($uploaded->file_path);
        $this->assertNotNull($uploaded->fileUrl());
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists(
            \App\Support\StoredPublicPath::diskRelative($uploaded->file_path)
        );

        foreach (['student' => $student, 'teacher' => $teacher] as $prefix => $user) {
            $this->actingAs($user)
                ->get(route($prefix.'.library.index'))
                ->assertOk()
                ->assertSee('Premier Law College', false)
                ->assertSee('Global Premier Law College', false);

            $this->actingAs($user)
                ->get(route($prefix.'.library.index', ['library' => 'premier']))
                ->assertOk()
                ->assertSee('Uploaded Textbook', false)
                ->assertSee('aria-label="Download"', false)
                ->assertSee('Shelf Title', false)
                ->assertDontSee('Coming soon', false);
        }

        $this->actingAs($student)
            ->post(route('student.library.hold', $physical))
            ->assertRedirect(route('student.library.index', ['library' => 'premier']))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('library_holds', 1);
        $this->assertTrue($physical->fresh()->availability_status === LibraryBook::AVAILABILITY_ON_HOLD);
    }

    public function test_hold_allocate_return_happy_path(): void
    {
        $institute = $this->seedLms();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = User::factory()->student()->create(['name' => 'Hold Student']);
        $book = $this->makePhysicalBook($institute, ['sr_no' => 'HOLD-1', 'title' => 'Holdable Title']);

        $hold = LibraryHold::query()->create([
            'institute_id' => $institute->id,
            'library_book_id' => $book->id,
            'requester_user_id' => $student->id,
            'requester_role' => 'student',
            'status' => LibraryHold::STATUS_PENDING,
            'requested_at' => now(),
        ]);
        $book->availability_status = LibraryBook::AVAILABILITY_ON_HOLD;
        $book->save();

        $this->actingAs($admin)
            ->post(route('library.holds.allocate', $hold), [
                'due_at' => now()->addDays(10)->toDateString(),
            ])
            ->assertRedirect(route('library.holds.index', ['library' => 'premier', 'status' => 'allocated']));

        $hold->refresh();
        $this->assertSame(LibraryHold::STATUS_ALLOCATED, $hold->status);
        $this->assertSame(LibraryBook::AVAILABILITY_ALLOCATED, $book->fresh()->availability_status);
        $this->assertNotNull($hold->due_at);

        $this->actingAs($admin)
            ->post(route('library.holds.return', $hold))
            ->assertRedirect(route('library.holds.index', ['library' => 'premier', 'status' => 'pending']));

        $this->assertSame(LibraryHold::STATUS_RETURNED, $hold->fresh()->status);
        $this->assertSame(LibraryBook::AVAILABILITY_AVAILABLE, $book->fresh()->availability_status);
    }

    public function test_admin_can_create_librarian_and_librarian_can_access_holds(): void
    {
        $this->seedLms();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('librarians.store'), [
                'name' => 'Campus Librarian',
                'email' => '',
                'password' => 'lib-secret-9',
            ])
            ->assertRedirect(route('librarians.index'));

        $librarian = User::query()->where('name', 'Campus Librarian')->firstOrFail();
        $this->assertSame('librarian', $librarian->role);
        $this->assertSame('lib-secret-9', $librarian->portal_password);

        auth('admin')->logout();

        $this->post(route('login.teacher.store'), [
            'name' => 'Campus Librarian',
            'password' => 'lib-secret-9',
        ])->assertRedirect(route('librarian.dashboard'));

        $this->assertAuthenticatedAs($librarian, 'librarian');
        $this->assertGuest('admin');
        $this->assertGuest('teacher');

        // Admin portal stays separate while librarian is signed in on their own guard.
        $this->get(route('home'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Teacher login', false)
            ->assertSee('Student login', false)
            ->assertDontSee('Library dashboard', false);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        // Admin library URLs require admin — librarian uses /librarian/*.
        $this->actingAs($librarian, 'librarian')
            ->get(route('library.dashboard'))
            ->assertRedirect(route('login'));

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Choose a library', false)
            ->assertDontSee('Fee collected today', false)
            ->assertDontSee('Active enrollments', false);

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarian.holds.index'))
            ->assertOk();

        $this->actingAs($librarian, 'librarian')
            ->get(route('librarians.index'))
            ->assertRedirect(route('login'));

        // Admin can sign in in the same browser without replacing the librarian session.
        $adminPassword = 'password';
        PortalCredentials::applyPassword($admin, $adminPassword);
        $admin->save();

        $this->post(route('login.store'), [
            'name' => $admin->name,
            'password' => $adminPassword,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($librarian, 'librarian');

        $this->get(route('dashboard'))
            ->assertOk();

        // Admin library stays on /library/* as admin (not librarian profile).
        $this->get(route('library.dashboard'))
            ->assertOk()
            ->assertSee('Choose a library', false);

        // Librarian portal stays on /librarian/*.
        $this->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Choose a library', false);

        $this->assertAuthenticatedAs($librarian, 'librarian');
        $this->assertAuthenticatedAs($admin, 'admin');

        auth('admin')->logout();
        auth('librarian')->logout();

        // Reverse order: admin first, then librarian via teacher link.
        $this->post(route('login.store'), [
            'name' => $admin->name,
            'password' => $adminPassword,
        ])->assertRedirect(route('dashboard'));

        $this->post(route('login.teacher.store'), [
            'name' => 'Campus Librarian',
            'password' => 'lib-secret-9',
        ])->assertRedirect(route('librarian.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($librarian, 'librarian');

        $this->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Choose a library', false)
            ->assertDontSee('Fee collected today', false);

        $this->get(route('library.dashboard'))
            ->assertOk()
            ->assertSee('Premier Law College', false)
            ->assertSee('Global Premier Law College', false);

        $this->get(route('dashboard'))
            ->assertOk();

        auth('admin')->logout();
        auth('librarian')->logout();

        $this->post(route('login.store'), [
            'name' => 'Campus Librarian',
            'password' => 'lib-secret-9',
        ])->assertSessionHasErrors('name');
    }

    public function test_assistant_cannot_access_library_by_default(): void
    {
        $this->seedLms();
        $assistant = User::factory()->assistant()->create([
            'permissions' => ['students', 'academic'],
        ]);

        $this->actingAs($assistant)
            ->get(route('library.books.index', ['library' => 'premier']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_books_and_categories_are_scoped_per_library_brand(): void
    {
        $institute = $this->seedLms();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('library.categories.store'), [
                'library' => 'premier',
                'name' => 'Shared Name',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('library.categories.store'), [
                'library' => 'global',
                'name' => 'Shared Name',
            ])
            ->assertRedirect();

        $this->assertSame(2, LibraryCategory::query()->where('name', 'Shared Name')->count());

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'library' => 'premier',
                'books' => [['title' => 'Premier Only Book', 'quantity' => 1]],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'premier']));

        $this->actingAs($admin)
            ->post(route('library.books.store'), [
                'library' => 'global',
                'books' => [['title' => 'Global Only Book', 'quantity' => 1]],
            ])
            ->assertRedirect(route('library.books.index', ['library' => 'global']));

        $this->actingAs($admin)
            ->get(route('library.books.index', ['library' => 'premier']))
            ->assertOk()
            ->assertSee('Premier Only Book', false)
            ->assertDontSee('Global Only Book', false)
            ->assertSee('Premier Law College', false);

        $this->actingAs($admin)
            ->get(route('library.books.index', ['library' => 'global']))
            ->assertOk()
            ->assertSee('Global Only Book', false)
            ->assertDontSee('Premier Only Book', false);

        $premierBook = LibraryBook::query()->where('title', 'Premier Only Book')->firstOrFail();
        $this->assertSame('premier', $premierBook->library_brand);
        $this->assertSame('1', $premierBook->sr_no);

        $globalBook = LibraryBook::query()->where('title', 'Global Only Book')->firstOrFail();
        $this->assertSame('global', $globalBook->library_brand);
        $this->assertSame('1', $globalBook->sr_no);

        $this->actingAs($admin)
            ->get(route('library.dashboard'))
            ->assertOk()
            ->assertSee('Premier Law College', false)
            ->assertSee('Global Premier Law College', false)
            ->assertSee('Choose a library', false);

        $this->actingAs($admin)
            ->get(route('library.books.index', ['library' => 'global']))
            ->assertOk()
            ->assertSee('Global Only Book', false)
            ->assertDontSee('Premier Only Book', false);
    }
}
