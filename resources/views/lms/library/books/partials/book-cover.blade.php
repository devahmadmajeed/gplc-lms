@php
    /** @var \App\Models\LibraryBook $book */
    $previewPdfUrl = $book->previewPdfUrl();
    $coverHref = $previewPdfUrl
        ?? $book->fileUrl()
        ?? $book->onlineUrl()
        ?? ($coverFallbackHref ?? null);
@endphp
<div class="relative aspect-[3/4] w-full overflow-hidden bg-slate-100">
    @if ($previewPdfUrl)
        <iframe
            src="{{ $previewPdfUrl }}#page=1&toolbar=0&navpanes=0&scrollbar=0&view=FitH"
            title="Preview — {{ $book->displayTitle() }}"
            class="pointer-events-none absolute inset-0 h-[118%] w-full origin-top scale-[1.02] border-0 bg-white"
            loading="lazy"
            tabindex="-1"
        ></iframe>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-black/25 to-transparent"></div>
    @elseif ($book->isDocUpload())
        <div class="flex h-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-sky-50 via-white to-sky-100 px-4 text-center">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-600 text-lg font-bold tracking-wide text-white shadow-sm">DOC</span>
            <p class="line-clamp-3 text-xs font-semibold text-sky-950/80">{{ $book->fileDisplayName() ?? 'Word document' }}</p>
        </div>
    @elseif ($book->isOnline())
        <div class="flex h-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-indigo-50 via-white to-cyan-50 px-4 text-center">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                </svg>
            </span>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-800/70">Online link</p>
            <p class="line-clamp-2 text-xs font-medium text-ink-muted">{{ $book->location_value ?: 'External resource' }}</p>
        </div>
    @else
        {{-- Physical shelf book placeholder --}}
        <div class="relative flex h-full items-stretch overflow-hidden bg-gradient-to-br from-amber-100 via-orange-50 to-rose-100">
            <div class="w-3 shrink-0 bg-gradient-to-b from-amber-800 via-amber-700 to-amber-900 shadow-inner"></div>
            <div class="relative flex flex-1 flex-col justify-between px-4 py-5">
                <div class="absolute inset-y-0 left-0 w-px bg-white/50"></div>
                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-900/50">On shelf</p>
                <div>
                    <p class="flex h-14 w-14 items-center justify-center rounded-xl bg-amber-900 text-lg font-bold tracking-wide text-amber-50 shadow-md">
                        {{ $book->coverInitials() }}
                    </p>
                    <p class="mt-3 line-clamp-3 text-sm font-semibold leading-snug text-amber-950">{{ $book->title }}</p>
                    @if (filled($book->artist_name))
                        <p class="mt-1 line-clamp-1 text-xs text-amber-900/70">{{ $book->artist_name }}</p>
                    @endif
                </div>
                <p class="text-[11px] font-medium text-amber-900/55">
                    {{ filled($book->location_value) ? $book->location_value : 'Campus shelf' }}
                </p>
            </div>
        </div>
    @endif

    @if ($coverHref)
        <a
            href="{{ $coverHref }}"
            target="_blank"
            rel="noopener noreferrer"
            class="absolute inset-0 z-10"
            aria-label="Open {{ $book->displayTitle() }}"
        ></a>
    @endif
</div>
