@extends('layouts.app')
@section('title', 'Library books — '.config('app.name'))
@section('heading', 'Library books')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.library.partials.brand-tabs', [
        'libraryBrand' => $libraryBrand,
        'showHoldsQueue' => true,
    ])

    <div class="mb-4">
        <a href="{{ library_route('books.create', ['library' => $libraryBrand]) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add book</a>
    </div>

    <form
        method="get"
        action="{{ library_route('books.index') }}"
        class="mb-5 rounded-2xl border border-border bg-surface p-4 shadow-card"
        x-data="{ debounce: null, queueSubmit() { clearTimeout(this.debounce); this.debounce = setTimeout(() => { if (typeof this.$el.requestSubmit === 'function') { this.$el.requestSubmit(); } else { this.$el.submit(); } }, 350); } }"
    >
        <input type="hidden" name="library" value="{{ $libraryBrand }}">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
            <label class="block sm:col-span-2 xl:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Sr no, title, category, artist…"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm"
                    @input="queueSubmit()"
                >
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Catalog</span>
                <select name="active" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" @change="$el.form.requestSubmit()">
                    <option value="active" @selected($activeFilter === 'active')>Active</option>
                    <option value="deactivated" @selected($activeFilter === 'deactivated')>Deactivated</option>
                    <option value="all" @selected($activeFilter === 'all')>All</option>
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Category</span>
                <select name="category_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" @change="$el.form.requestSubmit()">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Type</span>
                <select name="location_type" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" @change="$el.form.requestSubmit()">
                    <option value="">All</option>
                    <option value="physical" @selected($locationType === 'physical')>Shelf</option>
                    <option value="online" @selected($locationType === 'online')>Link</option>
                    <option value="file" @selected($locationType === 'file')>Online</option>
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Availability</span>
                <select name="availability" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" @change="$el.form.requestSubmit()">
                    <option value="">All</option>
                    <option value="available" @selected($availability === 'available')>Available</option>
                    <option value="on_hold" @selected($availability === 'on_hold')>On hold</option>
                    <option value="allocated" @selected($availability === 'allocated')>Allocated</option>
                </select>
            </label>
        </div>
    </form>

    @php
        $pageBookIds = $books->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    @endphp

    <div
        x-data="{
            selected: [],
            pageIds: @js($pageBookIds),
            toggleAll(checked) {
                this.selected = checked ? [...this.pageIds] : [];
            },
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.selected.includes(id));
            },
        }"
    >
        <form
            method="post"
            action="{{ library_route('books.assign-category') }}"
            class="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-accent/20 bg-accent/[0.04] p-4"
            x-show="selected.length > 0"
            x-cloak
        >
            @csrf
            <input type="hidden" name="library" value="{{ $libraryBrand }}">
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="book_ids[]" :value="id">
            </template>
            @foreach (['q' => $q, 'active' => $activeFilter, 'category_id' => $categoryId, 'location_type' => $locationType, 'availability' => $availability] as $key => $value)
                @if (filled($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <p class="w-full text-sm font-semibold text-ink sm:w-auto sm:pb-2">
                <span x-text="selected.length"></span> selected
            </p>
            <label class="block min-w-[12rem] flex-1">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Assign category</span>
                <select name="library_category_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">No category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">
                Apply category
            </button>
            <button type="button" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:bg-surface-muted" @click="selected = []">
                Clear
            </button>
        </form>

        <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
            <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-3 sm:px-5">
                <div class="flex items-center gap-3">
                    <input
                        type="checkbox"
                        class="h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                        :checked="allSelected"
                        @change="toggleAll($event.target.checked)"
                        @disabled($books->isEmpty())
                        aria-label="Select all books on this page"
                    >
                    <p class="text-sm font-semibold text-ink">Catalog</p>
                </div>
                <p class="text-xs text-ink-muted">{{ $books->total() }} result{{ $books->total() === 1 ? '' : 's' }}</p>
            </div>

            {{-- Mobile cards --}}
            <div class="divide-y divide-border md:hidden">
                @forelse ($books as $book)
                    @php $openUrl = $book->openUrl(); @endphp
                    <div @class(['p-4', 'opacity-60' => ! $book->is_active])>
                        <div class="flex items-start gap-3">
                            <input
                                type="checkbox"
                                class="mt-1 h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                                value="{{ $book->id }}"
                                :checked="selected.includes('{{ $book->id }}')"
                                @change="
                                    const id = '{{ $book->id }}';
                                    if ($event.target.checked) {
                                        if (! selected.includes(id)) selected.push(id);
                                    } else {
                                        selected = selected.filter((value) => value !== id);
                                    }
                                "
                                aria-label="Select {{ $book->displayTitle() }}"
                            >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink">
                                            @if ($openUrl)
                                                <a href="{{ $openUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent">{{ $book->displayTitle() }}</a>
                                            @else
                                                {{ $book->displayTitle() }}
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            Sr {{ $book->is_active ? $book->sr_no : '—' }}
                                            · {{ $book->category?->name ?: 'No category' }}
                                            @if ($book->publish_year)
                                                · {{ $book->publish_year }}
                                            @endif
                                        </p>
                                    </div>
                                    @include('lms.library.books.partials.book-actions', ['book' => $book, 'compact' => true])
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    @if ($book->location_type === 'online')
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800">Link</span>
                                    @elseif ($book->location_type === 'file')
                                        <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-800">Online</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">Shelf</span>
                                    @endif
                                    @if (! $book->is_active)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">Deactivated</span>
                                    @else
                                        <span class="rounded-full bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold capitalize text-slate-700">{{ str_replace('_', ' ', $book->availability_status) }}</span>
                                    @endif
                                </div>
                                @if (filled($book->artist_name) || filled($book->publisher) || filled($book->location_value) || $book->hasDownloadableFile())
                                    <p class="mt-2 truncate text-xs text-ink-muted">
                                        @if (filled($book->artist_name)){{ $book->artist_name }}@endif
                                        @if (filled($book->artist_name) && filled($book->publisher)) · @endif
                                        @if (filled($book->publisher)){{ $book->publisher }}@endif
                                        @if ((filled($book->artist_name) || filled($book->publisher)) && (filled($book->location_value) || $book->hasDownloadableFile())) · @endif
                                        @if ($book->hasDownloadableFile())
                                            {{ $book->fileDisplayName() ?? 'Downloadable file' }}
                                        @elseif (filled($book->location_value))
                                            {{ $book->location_value }}
                                        @endif
                                    </p>
                                @endif
                                @if ($openUrl || $book->hasDownloadableFile())
                                    <div class="mt-2">
                                        @include('lms.library.partials.open-download-actions', ['book' => $book, 'openUrl' => $openUrl])
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-12 text-center text-sm text-ink-muted">
                        No books in this library yet.
                        <a href="{{ library_route('books.create', ['library' => $libraryBrand]) }}" class="font-semibold text-accent">Add the first book</a>
                    </div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead class="bg-surface-muted/50">
                        <tr class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="w-10 px-4 py-3"></th>
                            <th class="px-3 py-3">Sr</th>
                            <th class="px-3 py-3">Title</th>
                            <th class="px-3 py-3">Category</th>
                            <th class="hidden px-3 py-3 lg:table-cell">Year</th>
                            <th class="hidden px-3 py-3 xl:table-cell">Publisher</th>
                            <th class="hidden px-3 py-3 xl:table-cell">Artist</th>
                            <th class="px-3 py-3">Type</th>
                            <th class="px-3 py-3">Location</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @forelse ($books as $book)
                            @php
                                $openUrl = $book->openUrl();
                                $locationTitle = $book->hasDownloadableFile()
                                    ? ($book->fileDisplayName() ?? 'File')
                                    : $book->location_value;
                            @endphp
                            <tr @class(['transition hover:bg-surface-muted/40', 'opacity-60' => ! $book->is_active])>
                                <td class="px-4 py-3">
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                                        value="{{ $book->id }}"
                                        :checked="selected.includes('{{ $book->id }}')"
                                        @change="
                                            const id = '{{ $book->id }}';
                                            if ($event.target.checked) {
                                                if (! selected.includes(id)) selected.push(id);
                                            } else {
                                                selected = selected.filter((value) => value !== id);
                                            }
                                        "
                                        aria-label="Select {{ $book->displayTitle() }}"
                                    >
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-ink-muted">{{ $book->is_active ? $book->sr_no : '—' }}</td>
                                <td class="max-w-[16rem] px-3 py-3 font-medium text-ink">
                                    @if ($openUrl)
                                        <a href="{{ $openUrl }}" target="_blank" rel="noopener noreferrer" class="line-clamp-2 hover:text-accent" title="{{ $book->displayTitle() }}">
                                            {{ $book->displayTitle() }}
                                        </a>
                                    @else
                                        <span class="line-clamp-2">{{ $book->displayTitle() }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-ink-muted">{{ $book->category?->name ?: '—' }}</td>
                                <td class="hidden px-3 py-3 tabular-nums text-ink-muted lg:table-cell">{{ $book->publish_year ?: '—' }}</td>
                                <td class="hidden max-w-[10rem] truncate px-3 py-3 text-ink-muted xl:table-cell" title="{{ $book->publisher }}">{{ $book->publisher ?: '—' }}</td>
                                <td class="hidden max-w-[10rem] truncate px-3 py-3 text-ink-muted xl:table-cell" title="{{ $book->artist_name }}">{{ $book->artist_name ?: '—' }}</td>
                                <td class="px-3 py-3">
                                    @if ($book->location_type === 'online')
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800">Link</span>
                                    @elseif ($book->location_type === 'file')
                                        <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-800">Online</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">Shelf</span>
                                    @endif
                                </td>
                                <td class="max-w-[12rem] px-3 py-3 text-ink-muted" title="{{ $locationTitle }}">
                                    @if ($openUrl || $book->hasDownloadableFile())
                                        @include('lms.library.partials.open-download-actions', ['book' => $book, 'openUrl' => $openUrl])
                                    @else
                                        <span class="truncate">{{ $book->location_value ?: '—' }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    @if (! $book->is_active)
                                        <span class="text-xs font-semibold text-ink-muted">Deactivated</span>
                                    @else
                                        <span class="text-xs font-semibold capitalize text-ink">{{ str_replace('_', ' ', $book->availability_status) }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @include('lms.library.books.partials.book-actions', ['book' => $book, 'compact' => true])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-12 text-center text-sm text-ink-muted">
                                    No books in this library yet.
                                    <a href="{{ library_route('books.create', ['library' => $libraryBrand]) }}" class="font-semibold text-accent">Add the first book</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($books->hasPages())
                <div class="border-t border-border px-4 py-4 sm:px-5">{{ $books->links() }}</div>
            @endif
        </div>
    </div>
@endsection
