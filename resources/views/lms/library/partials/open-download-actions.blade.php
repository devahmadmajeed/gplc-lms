@php
    /** @var \App\Models\LibraryBook $book */
    $openUrl = $openUrl ?? $book->openUrl();
    $fileUrl = $fileUrl ?? $book->fileUrl();
    $showOpen = $showOpen ?? filled($openUrl);
    $showDownload = $showDownload ?? $book->hasDownloadableFile();
@endphp
@if ($showOpen || $showDownload)
    <div class="inline-flex items-center gap-1.5">
        @if ($showOpen && $openUrl)
            <a
                href="{{ $openUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-700 ring-1 ring-sky-200/80 transition hover:bg-sky-200 hover:text-sky-900"
                title="Open"
                aria-label="Open"
            >
                <x-icons name="eye" class="h-4 w-4" />
            </a>
        @endif
        @if ($showDownload && $fileUrl)
            <a
                href="{{ $fileUrl }}"
                download="{{ $book->fileDisplayName() ?? 'book' }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-700 ring-1 ring-violet-200/80 transition hover:bg-violet-200 hover:text-violet-900"
                title="Download{{ $book->fileDisplayName() ? ' — '.$book->fileDisplayName() : '' }}"
                aria-label="Download"
            >
                <x-icons name="download" class="h-4 w-4" />
            </a>
        @endif
    </div>
@endif
