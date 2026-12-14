@extends('layouts.app')
@section('title', 'Library — '.config('app.name'))
@section('heading', 'Library')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        use App\Support\LibraryBrand;
    @endphp

    <div class="mb-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <a
                href="{{ route($routePrefix.'.library.index') }}"
                class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted sm:flex-none"
            >
                ← Switch library
            </a>
        </div>
        <h2 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl">{{ LibraryBrand::label($libraryBrand) }}</h2>
    </div>

    @if ($myActiveHolds->isNotEmpty())
        <x-lms.data-shell title="My holds" class="mb-6">
            <ul class="space-y-3 text-sm">
                @foreach ($myActiveHolds as $hold)
                    <li class="flex flex-wrap items-center justify-between gap-3 border-b border-border/60 pb-3 last:border-0 last:pb-0">
                        <div>
                            <p class="font-medium text-ink">{{ $hold->book?->displayTitle() ?? 'Book' }}</p>
                            <p class="text-xs text-ink-muted">
                                Status: <span class="capitalize">{{ $hold->status }}</span>
                                @if ($hold->due_at)
                                    · Due {{ $hold->due_at->displayDate() }}
                                @endif
                            </p>
                        </div>
                        @if ($hold->isCancellable())
                            <form method="post" action="{{ route($routePrefix.'.library.hold.cancel', $hold) }}" onsubmit="return confirm('Cancel this hold request?');">
                                @csrf
                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">Cancel</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-lms.data-shell>
    @endif

    <form
        method="get"
        action="{{ route($routePrefix.'.library.index') }}"
        class="mb-6 space-y-3 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5"
        x-data="{ debounce: null, queueSubmit() { clearTimeout(this.debounce); this.debounce = setTimeout(() => { if (typeof this.$el.requestSubmit === 'function') { this.$el.requestSubmit(); } else { this.$el.submit(); } }, 350); } }"
    >
        <input type="hidden" name="library" value="{{ $libraryBrand }}">
        <div class="flex flex-wrap items-end gap-3">
            <label class="block w-full min-w-0 flex-1 sm:min-w-[14rem]">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search catalog</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Title, artist, publisher, sr no, year"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    @input="queueSubmit()"
                >
            </label>
            <label class="block w-full min-w-0 sm:w-auto sm:min-w-[9rem]">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Type</span>
                <select name="location_type" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" @change="$el.form.requestSubmit()">
                    <option value="">All</option>
                    <option value="physical" @selected($locationType === 'physical')>Shelf</option>
                    <option value="online" @selected($locationType === 'online')>Link</option>
                    <option value="file" @selected($locationType === 'file')>Online</option>
                </select>
            </label>
            <a href="{{ route($routePrefix.'.library.index', ['library' => $libraryBrand]) }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Reset</a>
        </div>
    </form>

    <x-lms.data-shell title="Catalog">
        <div class="overflow-x-auto">
            <table class="lms-stack-on-mobile w-full min-w-[800px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-3">Sr No</th>
                        <th class="pb-2 pr-3">Title</th>
                        <th class="pb-2 pr-3">Year</th>
                        <th class="pb-2 pr-3">Publisher</th>
                        <th class="pb-2 pr-3">Artist</th>
                        <th class="pb-2 pr-3">Type</th>
                        <th class="pb-2 pr-3">Availability</th>
                        <th class="pb-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        @php
                            $myHold = $myActiveHolds->get($book->id);
                            $openUrl = $book->openUrl();
                            $fileUrl = $book->fileUrl();
                        @endphp
                        <tr class="border-b border-border/70">
                            <td class="py-2.5 pr-3 font-mono text-xs" data-label="Sr No">{{ $book->sr_no }}</td>
                            <td class="py-2.5 pr-3 font-medium text-ink" data-label="Title">
                                @if ($openUrl)
                                    <a href="{{ $openUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent">
                                        {{ $book->displayTitle() }}
                                    </a>
                                @else
                                    {{ $book->displayTitle() }}
                                @endif
                            </td>
                            <td class="py-2.5 pr-3 tabular-nums text-ink-muted" data-label="Year">{{ $book->publish_year ?: '—' }}</td>
                            <td class="py-2.5 pr-3 text-ink-muted" data-label="Publisher">{{ $book->publisher ?: '—' }}</td>
                            <td class="py-2.5 pr-3 text-ink-muted" data-label="Artist">{{ $book->artist_name ?: '—' }}</td>
                            <td class="py-2.5 pr-3" data-label="Type">{{ $book->locationTypeLabel() }}</td>
                            <td class="py-2.5 pr-3 {{ $book->portalAvailabilityLabel() === 'Available' ? 'text-emerald-700' : 'text-amber-800' }}" data-label="Availability">
                                {{ $book->portalAvailabilityLabel() }}
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap" data-label="Actions">
                                @if ($book->isFile() && $fileUrl)
                                    @include('lms.library.partials.open-download-actions', ['book' => $book, 'openUrl' => $openUrl, 'fileUrl' => $fileUrl])
                                @elseif ($book->isOnline() && $openUrl)
                                    @include('lms.library.partials.open-download-actions', ['book' => $book, 'openUrl' => $openUrl, 'showDownload' => false])
                                @elseif ($book->isPhysical() && $book->isAvailableForHold() && ! $myHold)
                                    <form method="post" action="{{ route($routePrefix.'.library.hold', $book) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="font-semibold text-accent hover:text-accent-hover">Request hold</button>
                                    </form>
                                @elseif ($myHold?->isCancellable())
                                    <form method="post" action="{{ route($routePrefix.'.library.hold.cancel', $myHold) }}" class="inline" onsubmit="return confirm('Cancel this hold request?');">
                                        @csrf
                                        <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Cancel hold</button>
                                    </form>
                                @elseif ($myHold)
                                    <span class="text-xs font-semibold capitalize text-ink-muted">{{ $myHold->status }}</span>
                                @else
                                    <span class="text-xs text-ink-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-sm text-ink-muted">No books found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $books->links() }}</div>
    </x-lms.data-shell>
@endsection
