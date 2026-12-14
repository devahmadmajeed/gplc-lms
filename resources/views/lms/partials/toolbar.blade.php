@props([
    'title',
    'subtitle' => null,
    'primaryHref' => null,
    'primaryLabel' => null,
    'secondaryHref' => null,
    'secondaryLabel' => null,
    'tertiaryHref' => null,
    'tertiaryLabel' => null,
    'quaternaryHref' => null,
    'quaternaryLabel' => null,
    'showSearch' => true,
])
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h2 class="text-lg font-semibold tracking-tight text-ink">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-0.5 text-sm text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if ($showSearch)
            <div class="relative min-w-[12rem] flex-1 sm:max-w-xs">
                <input
                    type="search"
                    placeholder="Search…"
                    class="w-full rounded-xl border border-border bg-surface py-2.5 pl-10 pr-3 text-sm text-ink placeholder:text-ink-muted/70 shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                />
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </span>
            </div>
        @endif
        @if ($quaternaryHref && $quaternaryLabel)
            <a href="{{ $quaternaryHref }}" class="inline-flex items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">
                {{ $quaternaryLabel }}
            </a>
        @endif
        @if ($tertiaryHref && $tertiaryLabel)
            <a href="{{ $tertiaryHref }}" class="inline-flex items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">
                {{ $tertiaryLabel }}
            </a>
        @endif
        @if ($secondaryHref && $secondaryLabel)
            <a href="{{ $secondaryHref }}" class="inline-flex items-center justify-center rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">
                {{ $secondaryLabel }}
            </a>
        @endif
        @if ($primaryHref && $primaryLabel)
            <a href="{{ $primaryHref }}" class="inline-flex items-center justify-center rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                {{ $primaryLabel }}
            </a>
        @endif
    </div>
</div>
