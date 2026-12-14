@php
    /** @var \App\Models\LibraryBook $book */
    $compact = $compact ?? false;
    $showUrl = library_route('books.show', [$book, 'library' => \App\Support\LibraryBrand::normalize($book->library_brand)]);
@endphp
<article @class([
    'group flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-surface shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-accent/30 hover:shadow-float',
    'opacity-60' => ! $book->is_active,
])>
    @include('lms.library.books.partials.book-cover', [
        'book' => $book,
        'coverFallbackHref' => $showUrl,
    ])

    <div class="flex flex-1 flex-col gap-2 p-3.5 sm:p-4">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-ink-muted">
                    Sr {{ $book->is_active ? $book->sr_no : '—' }}
                </p>
                <h3 class="mt-0.5 line-clamp-2 text-sm font-semibold leading-snug text-ink" title="{{ $book->displayTitle() }}">
                    <a href="{{ $showUrl }}" class="transition hover:text-accent">{{ $book->displayTitle() }}</a>
                </h3>
            </div>
            @unless ($compact)
                <div class="shrink-0">
                    @include('lms.library.books.partials.book-actions', ['book' => $book, 'compact' => true])
                </div>
            @endunless
        </div>

        <p class="line-clamp-1 text-xs text-ink-muted">
            {{ $book->artist_name ?: 'Unknown author' }}
            @if ($book->publish_year)
                · {{ $book->publish_year }}
            @endif
        </p>

        <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-1">
            @if ($book->location_type === 'online')
                <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-800">Link</span>
            @elseif ($book->location_type === 'file')
                <span class="rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-800">Online</span>
            @else
                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">Shelf</span>
            @endif
            @if ($book->category)
                <span class="rounded-full bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $book->category->name }}</span>
            @endif
            @if (! $book->is_active)
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Deactivated</span>
            @else
                <span class="rounded-full bg-slate-50 px-2 py-0.5 text-[10px] font-semibold capitalize text-slate-600">{{ str_replace('_', ' ', $book->availability_status) }}</span>
            @endif
        </div>
    </div>
</article>
