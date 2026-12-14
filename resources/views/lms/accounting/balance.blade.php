@extends('layouts.app')
@section('title', 'Add balance — '.config('app.name'))
@section('heading', 'Add expense balance')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $money = fn ($amount) => \App\Support\MoneyAmount::formatMoneyDisplay($amount);
        $accountsNav = 'balance';
    @endphp

    @include('lms.accounting.partials.subnav')

    <p class="mb-4 text-sm text-ink-muted">Add funds to the expense pool for a specific day. Record where the money came from (bank, cash, donation, etc.).</p>

    <x-lms.data-shell title="Select date">
        <form method="get" action="{{ route('accounting.balance') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Date</span>
                <input type="date" name="date" value="{{ $dateInput }}" class="rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent">
            </label>
            <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Open date</button>
        </form>
    </x-lms.data-shell>

    @if ($isClosed)
        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            This day is already closed. Balance entries cannot be changed.
        </div>
    @endif

    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Opening CF</p>
            <p class="mt-2 text-xl font-bold tabular-nums">Rs. {{ $money($openingCf) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Added on this date</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-emerald-700">Rs. {{ $money($fundAdditionsTotal) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Expenses on this date</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-red-700">Rs. {{ $money($expensesTotal) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-accent bg-accent/5 p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Current balance</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-accent">Rs. {{ $money($closingCf) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-lms.data-shell title="Add balance entry">
            @if ($isClosed)
                <p class="text-sm text-ink-muted">Day is closed.</p>
            @else
                <form method="post" action="{{ route('accounting.day-close.balance.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateInput }}">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Amount (Rs.)</span>
                        <input type="text" name="amount" inputmode="numeric" required placeholder="100000" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Source — where did this money come from?</span>
                        <input type="text" name="source" required maxlength="255" placeholder="Cash from bank / Sir Saleem" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Notes (optional)</span>
                        <textarea name="notes" rows="3" maxlength="1000" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"></textarea>
                    </label>
                    <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add to balance</button>
                </form>
            @endif
        </x-lms.data-shell>

        <x-lms.data-shell title="Balance entries — {{ $workDate->format(config('lms.date_display', 'd M Y')) }}">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="pb-3 pr-4">Source</th>
                            <th class="pb-3 pr-4 text-right">Amount</th>
                            @unless ($isClosed)
                                <th class="pb-3 text-right">Action</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @forelse ($fundAdditions as $addition)
                            <tr>
                                <td class="py-3 pr-4">
                                    <span class="font-medium">{{ $addition->source }}</span>
                                    @if ($addition->notes)
                                        <span class="mt-0.5 block text-xs text-ink-muted">{{ $addition->notes }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right font-mono tabular-nums">Rs. {{ $money($addition->amount) }}</td>
                                @unless ($isClosed)
                                    <td class="py-3 text-right">
                                        <form method="post" action="{{ route('accounting.day-close.balance.destroy', $addition) }}" class="inline" onsubmit="return confirm('Remove this balance entry?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-700">Remove</button>
                                        </form>
                                    </td>
                                @endunless
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isClosed ? 2 : 3 }}" class="py-10 text-center text-ink-muted">No balance added for this date.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($fundAdditions->isNotEmpty())
                        <tfoot class="border-t-2 border-ink">
                            <tr>
                                <td class="py-3 pr-4 text-right text-xs font-semibold uppercase text-ink-muted">Total added</td>
                                <td class="py-3 pr-4 text-right font-mono text-lg font-bold tabular-nums">Rs. {{ $money($fundAdditionsTotal) }}</td>
                                @unless ($isClosed)
                                    <td></td>
                                @endunless
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-lms.data-shell>
    </div>
@endsection
