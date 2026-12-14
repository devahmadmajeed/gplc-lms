@extends('layouts.app')
@section('title', 'Daily closing — '.config('app.name'))
@section('heading', 'Daily closing')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $money = fn ($amount) => \App\Support\MoneyAmount::formatMoneyDisplay($amount);
        $accountsNav = 'day-close';
    @endphp

    @include('lms.accounting.partials.subnav')

    <x-lms.data-shell title="Work date">
        <form method="get" action="{{ route('accounting.day-close') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Date</span>
                <input type="date" name="date" value="{{ $dateInput }}" class="rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent">
            </label>
            <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Open day</button>
        </form>
    </x-lms.data-shell>

    @if ($isClosed)
        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            This day is closed. Rs. {{ $money($closingCf) }} was carried forward (CF). Entries are read-only.
        </div>
    @endif

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Opening CF</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-ink">Rs. {{ $money($openingCf) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Added today</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-700">+ Rs. {{ $money($fundAdditionsTotal) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Expenses today</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-red-700">− Rs. {{ $money($expensesTotal) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-accent bg-accent/5 p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Current balance</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-accent">Rs. {{ $money($closingCf) }}</p>
            <p class="mt-1 text-xs text-ink-muted">{{ $isClosed ? 'Closing CF' : 'Available now' }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Fee collection</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-ink">Rs. {{ $money($feeCollection) }}</p>
            <p class="mt-1 text-xs text-ink-muted">Today only (reference)</p>
        </div>
    </div>

    @if (! $isClosed && $availableBalance <= 0 && $fundAdditionsTotal <= 0 && $openingCf <= 0)
        <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            No balance available. <a href="{{ route('accounting.balance', ['date' => $dateInput]) }}" class="font-semibold underline">Add balance</a> before recording expenses.
        </div>
    @elseif (! $isClosed && $availableBalance <= 0)
        <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            Balance is zero. <a href="{{ route('accounting.balance', ['date' => $dateInput]) }}" class="font-semibold underline">Add more balance</a> to continue expenses.
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-5">
        <x-lms.data-shell title="Record expense" class="xl:col-span-2">
            @if ($isClosed)
                <p class="text-sm text-ink-muted">Day is closed — expenses cannot be added.</p>
            @elseif ($categories->isEmpty())
                <p class="text-sm text-amber-800">
                    No categories yet.
                    <a href="{{ route('accounting.categories') }}" class="font-semibold text-accent hover:text-accent-hover">Add categories</a>
                    before recording expenses.
                </p>
            @else
                <form method="post" action="{{ route('accounting.day-close.expenses.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateInput }}">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Expense name</span>
                        <input type="text" name="name" required maxlength="255" placeholder="Tea refreshment / Adeel travel" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Amount (Rs.)</span>
                            <input type="text" name="amount" inputmode="numeric" required placeholder="500" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Category</span>
                            <select name="category_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Notes (optional)</span>
                        <textarea name="notes" rows="2" maxlength="1000" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"></textarea>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
                        <p class="text-sm text-ink-muted">Available: <span class="font-bold text-ink">Rs. {{ $money($availableBalance) }}</span></p>
                        <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Record expense</button>
                    </div>
                </form>
            @endif
        </x-lms.data-shell>

        <x-lms.data-shell title="Today's expenses" class="xl:col-span-3">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[32rem] text-left text-sm">
                    <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="pb-3 pr-4">Name</th>
                            <th class="pb-3 pr-4">Category</th>
                            <th class="pb-3 pr-4 text-right">Amount</th>
                            @unless ($isClosed)
                                <th class="pb-3 text-right">Action</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @forelse ($expenses as $expense)
                            <tr>
                                <td class="py-3 pr-4 font-medium">{{ $expense->name }}</td>
                                <td class="py-3 pr-4 text-ink-muted">{{ $expense->category?->name ?? '—' }}</td>
                                <td class="py-3 pr-4 text-right font-mono tabular-nums">Rs. {{ $money($expense->amount) }}</td>
                                @unless ($isClosed)
                                    <td class="py-3 text-right">
                                        <form method="post" action="{{ route('accounting.day-close.expenses.destroy', $expense) }}" class="inline" onsubmit="return confirm('Remove this expense?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-700">Remove</button>
                                        </form>
                                    </td>
                                @endunless
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isClosed ? 3 : 4 }}" class="py-10 text-center text-ink-muted">No expenses recorded for this day.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($expenses->isNotEmpty())
                        <tfoot class="border-t-2 border-ink">
                            <tr>
                                <td colspan="{{ $isClosed ? 2 : 3 }}" class="py-3 pr-4 text-right text-xs font-semibold uppercase text-ink-muted">Day total</td>
                                <td class="py-3 pr-4 text-right font-mono text-lg font-bold tabular-nums">Rs. {{ $money($expensesTotal) }}</td>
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

    <x-lms.data-shell title="Close day" class="mt-6">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                <p class="text-xs font-semibold uppercase text-ink-muted">Opening CF</p>
                <p class="mt-1 text-lg font-bold tabular-nums">Rs. {{ $money($openingCf) }}</p>
            </div>
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                <p class="text-xs font-semibold uppercase text-ink-muted">Net today (+added −expenses)</p>
                <p class="mt-1 text-lg font-bold tabular-nums">Rs. {{ $money($fundAdditionsTotal - $expensesTotal) }}</p>
            </div>
            <div class="rounded-xl border border-accent/30 bg-accent/5 p-4">
                <p class="text-xs font-semibold uppercase text-accent">CF after close</p>
                <p class="mt-1 text-lg font-bold tabular-nums text-accent">Rs. {{ $money($closingCf) }}</p>
            </div>
        </div>

        @unless ($isClosed)
            <form method="post" action="{{ route('accounting.day-close.close') }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-border pt-5" onsubmit="return confirm('Close this day? Remaining balance will be carried forward (CF).');">
                @csrf
                <input type="hidden" name="date" value="{{ $dateInput }}">
                <label class="block min-w-[16rem] flex-1">
                    <span class="mb-1 block text-xs font-semibold text-ink-muted">Closing notes (optional)</span>
                    <input type="text" name="notes" maxlength="1000" placeholder="All verified" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                </label>
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Close day &amp; carry forward</button>
            </form>
        @else
            <p class="mt-4 text-sm text-ink-muted">
                Closed {{ $dailyClose->closed_at?->format(config('lms.datetime_display', 'd M Y H:i')) }}
                @if ($dailyClose->notes)
                    — {{ $dailyClose->notes }}
                @endif
            </p>
        @endunless
    </x-lms.data-shell>
@endsection
