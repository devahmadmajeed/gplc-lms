@php
    use App\Support\LibraryBrand;

    /** @var string $libraryBrand */
    $libraryBrand = LibraryBrand::normalize($libraryBrand ?? LibraryBrand::PREMIER);
    $showHoldsQueue = $showHoldsQueue ?? false;
@endphp

<div class="mb-5 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
        <a
            href="{{ library_route('dashboard') }}"
            class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted sm:flex-none"
        >
            ← Switch library
        </a>
        @if ($showHoldsQueue)
            <a
                href="{{ library_route('holds.index', ['library' => $libraryBrand]) }}"
                class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted sm:flex-none"
            >
                Holds queue →
            </a>
        @endif
    </div>
    <h2 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl">{{ LibraryBrand::label($libraryBrand) }}</h2>
</div>
