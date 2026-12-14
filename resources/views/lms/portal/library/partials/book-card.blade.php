@php
    /** @var \App\Models\LibraryBook $book */
    /** @var \App\Models\LibraryHold|null $myHold */
    /** @var string $routePrefix */
    $myHold = $myHold ?? null;
    $onlineUrl = $book->onlineUrl();
    $fileUrl = $book->fileUrl();
    $openUrl = $book->openUrl();
@endphp
<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-surface shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-accent/30 hover:shadow-float">
    @include('lms.library.books.partials.book-cover', ['book' => $book])

    <div class="flex flex-1 flex-col gap-2 p-3.5 sm:p-4">
        <div>
            <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Sr {{ $book->sr_no }}</p>
            <h3 class="mt-0.5 line-clamp-2 text-sm font-semibold leading-snug text-ink" title="{{ $book->displayTitle() }}">
                {{ $book->displayTitle() }}
            </h3>
            <p class="mt-1 line-clamp-1 text-xs text-ink-muted">
                {{ $book->artist_name ?: 'Unknown author' }}
                @if ($book->publish_year)
                    · {{ $book->publish_year }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <span @class([
                'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                'bg-sky-50 text-sky-800' => $book->isOnline(),
                'bg-violet-50 text-violet-800' => $book->isFile(),
                'bg-emerald-50 text-emerald-800' => $book->isPhysical(),
            ])>{{ $book->locationTypeLabel() }}</span>
            <span @class([
                'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                'bg-emerald-50 text-emerald-800' => $book->portalAvailabilityLabel() === 'Available',
                'bg-amber-50 text-amber-800' => $book->portalAvailabilityLabel() !== 'Available',
            ])>{{ $book->portalAvailabilityLabel() }}</span>
        </div>

        <div class="mt-auto pt-2">
            @if (($book->isFile() && $fileUrl) || ($book->isOnline() && $onlineUrl))
                @include('lms.library.partials.open-download-actions', [
                    'book' => $book,
                    'openUrl' => $openUrl,
                    'fileUrl' => $fileUrl,
                    'showDownload' => $book->isFile() && $fileUrl,
                ])
            @elseif ($book->isPhysical() && $book->isAvailableForHold() && ! $myHold)
                <form method="post" action="{{ route($routePrefix.'.library.hold', $book) }}">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-accent hover:text-accent-hover">Request hold</button>
                </form>
            @elseif ($myHold?->isCancellable())
                <form method="post" action="{{ route($routePrefix.'.library.hold.cancel', $myHold) }}" onsubmit="return confirm('Cancel this hold request?');">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">Cancel hold</button>
                </form>
            @elseif ($myHold)
                <span class="text-xs font-semibold capitalize text-ink-muted">{{ $myHold->status }}</span>
            @else
                <span class="text-xs text-ink-muted">Unavailable</span>
            @endif
        </div>
    </div>
</article>
