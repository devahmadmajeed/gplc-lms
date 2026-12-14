@extends('layouts.app')
@section('title', 'Library holds — '.config('app.name'))
@section('heading', 'Library holds')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.library.partials.brand-tabs', [
        'libraryBrand' => $libraryBrand,
    ])

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ library_route('books.index', ['library' => $libraryBrand]) }}" class="mr-2 text-sm font-semibold text-accent">← Books</a>
        @foreach (['pending' => 'Pending', 'allocated' => 'Allocated', 'all' => 'All'] as $key => $label)
            <a
                href="{{ library_route('holds.index', ['library' => $libraryBrand, 'status' => $key]) }}"
                @class([
                    'rounded-full px-3.5 py-1.5 text-sm font-semibold transition',
                    'bg-accent text-white' => $status === $key,
                    'border border-border text-ink-muted hover:bg-surface-muted' => $status !== $key,
                ])
            >{{ $label }}</a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
        <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-3 sm:px-5">
            <p class="text-sm font-semibold text-ink">Holds queue</p>
            <p class="text-xs text-ink-muted">{{ $holds->total() }} result{{ $holds->total() === 1 ? '' : 's' }}</p>
        </div>

        {{-- Mobile cards --}}
        <div class="divide-y divide-border md:hidden">
            @forelse ($holds as $hold)
                <div class="space-y-3 p-4">
                    <div>
                        <p class="font-semibold text-ink">{{ $hold->book?->displayTitle() ?? '—' }}</p>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Sr {{ $hold->book?->sr_no ?? '—' }}
                            · {{ $hold->requester?->name ?? '—' }}
                            <span class="capitalize">({{ $hold->requester_role }})</span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                        <span class="rounded-full bg-slate-50 px-2.5 py-0.5 font-semibold capitalize text-slate-700">{{ $hold->status }}</span>
                        <span>Requested {{ $hold->requested_at?->displayDateTime24() ?? '—' }}</span>
                        @if ($hold->due_at)
                            <span>Due {{ $hold->due_at->displayDate() }}</span>
                        @endif
                    </div>
                    <div>
                        @if ($hold->isPending())
                            <form method="post" action="{{ library_route('holds.allocate', $hold) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="min-w-[9rem] flex-1">
                                    <span class="mb-0.5 block text-[10px] font-semibold uppercase text-ink-muted">Due</span>
                                    <input type="date" name="due_at" value="{{ now()->addDays(14)->toDateString() }}" class="w-full rounded-lg border border-border px-2 py-1.5 text-xs">
                                </label>
                                <button type="submit" class="rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white">Allocate</button>
                            </form>
                        @elseif ($hold->isAllocated())
                            <form method="post" action="{{ library_route('holds.return', $hold) }}" onsubmit="return confirm('Mark this book as returned?');">
                                @csrf
                                <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted">Return</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-12 text-center text-sm text-ink-muted">No holds in this view.</div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-surface-muted/50">
                    <tr class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="px-4 py-3">Book</th>
                        <th class="px-3 py-3">Sr</th>
                        <th class="px-3 py-3">Requester</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Requested</th>
                        <th class="px-3 py-3">Due</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($holds as $hold)
                        <tr class="align-top transition hover:bg-surface-muted/40">
                            <td class="max-w-[16rem] px-4 py-3 font-medium text-ink">
                                <span class="line-clamp-2">{{ $hold->book?->displayTitle() ?? '—' }}</span>
                            </td>
                            <td class="px-3 py-3 font-mono text-xs text-ink-muted">{{ $hold->book?->sr_no ?? '—' }}</td>
                            <td class="px-3 py-3">
                                {{ $hold->requester?->name ?? '—' }}
                                <span class="block text-xs capitalize text-ink-muted">{{ $hold->requester_role }}</span>
                            </td>
                            <td class="px-3 py-3 capitalize">{{ $hold->status }}</td>
                            <td class="px-3 py-3 tabular-nums text-ink-muted">{{ $hold->requested_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="px-3 py-3 tabular-nums text-ink-muted">{{ $hold->due_at?->displayDate() ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($hold->isPending())
                                    <form method="post" action="{{ library_route('holds.allocate', $hold) }}" class="inline-flex flex-wrap items-end justify-end gap-2">
                                        @csrf
                                        <label class="text-left">
                                            <span class="mb-0.5 block text-[10px] font-semibold uppercase text-ink-muted">Due</span>
                                            <input type="date" name="due_at" value="{{ now()->addDays(14)->toDateString() }}" class="rounded-lg border border-border px-2 py-1 text-xs">
                                        </label>
                                        <button type="submit" class="rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white">Allocate</button>
                                    </form>
                                @elseif ($hold->isAllocated())
                                    <form method="post" action="{{ library_route('holds.return', $hold) }}" class="inline" onsubmit="return confirm('Mark this book as returned?');">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted">Return</button>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-ink-muted">No holds in this view.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($holds->hasPages())
            <div class="border-t border-border px-4 py-4 sm:px-5">{{ $holds->links() }}</div>
        @endif
    </div>
@endsection
