@extends('layouts.app')

@section('title', 'Library — '.config('app.name'))
@section('heading', 'Library')

@section('content')
    @include('lms.partials.flash-alerts')

    @php
        use App\Support\LibraryBrand;
    @endphp

    <div class="relative mb-8 overflow-hidden rounded-[1.75rem] border border-border bg-surface shadow-card">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_rgba(14,165,233,0.08),_transparent_55%),linear-gradient(135deg,_rgba(15,23,42,0.03),_transparent_40%)]"></div>
        <div class="relative px-5 py-7 sm:px-8 sm:py-9">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-accent">Campus libraries</p>
            <h2 class="mt-2 max-w-2xl text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Choose a library to manage books</h2>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-muted">
                Premier Law College and Global Premier Law College keep separate catalogs, categories, and shelf locations.
            </p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 lg:gap-6">
        @foreach (LibraryBrand::all() as $brand)
            @php
                $stats = $brandStats[$brand];
                $isPremier = $brand === LibraryBrand::PREMIER;
            @endphp
            <a
                href="{{ library_route('books.index', ['library' => $brand]) }}"
                class="group relative flex min-h-[22rem] flex-col overflow-hidden rounded-[1.75rem] border border-border bg-surface shadow-card transition duration-300 hover:-translate-y-1 hover:border-accent/40 hover:shadow-float focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40"
            >
                <div @class([
                    'pointer-events-none absolute inset-0 opacity-90 transition duration-300 group-hover:opacity-100',
                    'bg-[linear-gradient(160deg,_rgba(2,132,199,0.10),_transparent_45%),linear-gradient(0deg,_rgba(15,23,42,0.02),_transparent)]' => $isPremier,
                    'bg-[linear-gradient(160deg,_rgba(13,148,136,0.12),_transparent_45%),linear-gradient(0deg,_rgba(15,23,42,0.02),_transparent)]' => ! $isPremier,
                ])></div>

                <div class="relative flex flex-1 flex-col p-6 sm:p-8">
                    <div class="flex items-start justify-end gap-3">
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-ink-muted transition group-hover:text-accent">
                            Open catalog
                            <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                        </span>
                    </div>

                    <div class="mt-8 flex flex-1 flex-col items-center justify-center text-center">
                        <div class="flex h-36 w-36 items-center justify-center rounded-[1.5rem] border border-border/80 bg-white/90 p-4 shadow-sm ring-1 ring-black/5 transition duration-300 group-hover:scale-[1.03] sm:h-40 sm:w-40">
                            @if ($stats['logoUrl'])
                                <img
                                    src="{{ $stats['logoUrl'] }}"
                                    alt="{{ $stats['label'] }}"
                                    class="max-h-full max-w-full object-contain"
                                >
                            @else
                                <span class="text-4xl font-bold tracking-tight text-ink-muted">{{ $isPremier ? 'P' : 'G' }}</span>
                            @endif
                        </div>

                        <h3 class="mt-6 text-xl font-semibold tracking-tight text-ink sm:text-2xl">{{ $stats['label'] }}</h3>
                        <p class="mt-2 text-sm text-ink-muted">Books, categories, shelf, links &amp; uploads</p>
                    </div>

                    <div class="relative mt-8 grid grid-cols-2 gap-3 border-t border-border/80 pt-5 sm:grid-cols-4">
                        <div class="rounded-2xl bg-white/70 px-3 py-3 text-center ring-1 ring-border/60">
                            <p class="text-2xl font-semibold tabular-nums text-ink">{{ number_format($stats['total']) }}</p>
                            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Books</p>
                        </div>
                        <div class="rounded-2xl bg-white/70 px-3 py-3 text-center ring-1 ring-border/60">
                            <p class="text-2xl font-semibold tabular-nums text-ink">{{ number_format($stats['shelf']) }}</p>
                            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Shelf</p>
                        </div>
                        <div class="rounded-2xl bg-white/70 px-3 py-3 text-center ring-1 ring-border/60">
                            <p class="text-2xl font-semibold tabular-nums text-ink">{{ number_format($stats['online']) }}</p>
                            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Link</p>
                        </div>
                        <div class="rounded-2xl bg-white/70 px-3 py-3 text-center ring-1 ring-border/60">
                            <p class="text-2xl font-semibold tabular-nums text-ink">{{ number_format($stats['files']) }}</p>
                            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Online</p>
                        </div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
@endsection
