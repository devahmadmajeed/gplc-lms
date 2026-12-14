@extends('layouts.app')
@section('title', 'Expense report — '.config('app.name'))
@section('heading', 'Monthly expense report')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $money = fn ($amount) => \App\Support\MoneyAmount::formatMoneyDisplay($amount);
        $accountsNav = 'report';
        $monthInput = $monthInput ?? now()->format('Y-m');
    @endphp

    @include('lms.accounting.partials.subnav')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-muted">Date-wise expenses, category totals, and collection comparison.</p>
        <a href="{{ route('accounting.expenses.print', ['month' => $monthInput]) }}" target="_blank" class="inline-flex items-center rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-hover">
            Print report
        </a>
    </div>

    <x-lms.data-shell title="Select month">
        <form method="get" action="{{ route('accounting.expenses') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Month</span>
                <input type="month" name="month" value="{{ $monthInput }}" class="rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent">
            </label>
            <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Show report</button>
        </form>
    </x-lms.data-shell>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Fee collection</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-700">Rs. {{ $money($collection_total) }}</p>
            <p class="mt-1 text-xs text-ink-muted">{{ $month_label }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Total expenses</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-red-700">Rs. {{ $money($grand_total) }}</p>
            <p class="mt-1 text-xs text-ink-muted">{{ $expenses->count() }} {{ Str::plural('entry', $expenses->count()) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            @php $net = $collection_total - $grand_total; @endphp
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Net (collection − expenses)</p>
            <p @class(['mt-2 text-2xl font-bold tabular-nums', $net >= 0 ? 'text-emerald-700' : 'text-red-700'])>
                Rs. {{ $money(abs($net)) }}{{ $net < 0 ? ' deficit' : '' }}
            </p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Category check</p>
            @if ($categories_match_grand_total)
                <p class="mt-2 text-lg font-bold text-emerald-700">Matched</p>
                <p class="mt-1 text-xs text-ink-muted">Sum equals grand total</p>
            @else
                <p class="mt-2 text-lg font-bold text-red-700">Mismatch</p>
                <p class="mt-1 text-xs text-ink-muted">Rs. {{ $money($category_sum) }} vs Rs. {{ $money($grand_total) }}</p>
            @endif
        </div>
    </div>

    <x-lms.data-shell title="Collection vs expenses — {{ $month_label }}" class="mt-6">
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4 text-center">
                <p class="text-xs font-semibold uppercase text-ink-muted">Collection</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-emerald-700">Rs. {{ $money($collection_total) }}</p>
            </div>
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4 text-center">
                <p class="text-xs font-semibold uppercase text-ink-muted">Expenses</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-red-700">Rs. {{ $money($grand_total) }}</p>
            </div>
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4 text-center">
                <p class="text-xs font-semibold uppercase text-ink-muted">Balance</p>
                <p @class(['mt-1 text-xl font-bold tabular-nums', $net >= 0 ? 'text-emerald-700' : 'text-red-700'])>Rs. {{ $money($net) }}</p>
            </div>
        </div>
    </x-lms.data-shell>

    <x-lms.data-shell title="Expenses by date — {{ $month_label }}" class="mt-6">
        @forelse ($expenses_by_date as $date => $dayExpenses)
            <div @class(['mb-8 pb-8 border-b border-border/80 last:mb-0 last:pb-0 last:border-0'])>
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="text-base font-bold text-ink">
                        {{ \Carbon\Carbon::parse($date)->format(config('lms.date_display', 'd M Y')) }}
                    </h3>
                    <span class="text-sm font-semibold tabular-nums text-ink-muted">
                        {{ $dayExpenses->count() }} {{ Str::plural('item', $dayExpenses->count()) }} · Rs. {{ $money($dayExpenses->sum('amount')) }}
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[28rem] text-left text-sm">
                        <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                            <tr>
                                <th class="pb-2 pr-4">Name</th>
                                <th class="pb-2 pr-4">Category</th>
                                <th class="pb-2 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            @foreach ($dayExpenses as $expense)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium">{{ $expense->name }}</td>
                                    <td class="py-2.5 pr-4 text-ink-muted">{{ $expense->category?->name ?? '—' }}</td>
                                    <td class="py-2.5 text-right font-mono tabular-nums">Rs. {{ $money($expense->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <p class="py-10 text-center text-ink-muted">No expenses recorded for this month.</p>
        @endforelse

        @if ($expenses->isNotEmpty())
            <div class="mt-6 flex items-center justify-between border-t-2 border-ink pt-4">
                <span class="text-sm font-bold uppercase tracking-wide text-ink">Grand total</span>
                <span class="text-2xl font-bold tabular-nums text-ink">Rs. {{ $money($grand_total) }}</span>
            </div>
        @endif
    </x-lms.data-shell>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-lms.data-shell title="By category">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="pb-3 pr-4">Category</th>
                            <th class="pb-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @forelse ($category_totals as $row)
                            <tr>
                                <td class="py-3 pr-4 font-medium">{{ $row['category_name'] }}</td>
                                <td class="py-3 text-right font-mono tabular-nums">Rs. {{ $money($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-8 text-center text-ink-muted">No category data.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($category_totals->isNotEmpty())
                        <tfoot class="border-t-2 border-ink">
                            <tr>
                                <td class="py-3 pr-4 font-bold">Category total</td>
                                <td class="py-3 text-right font-mono text-lg font-bold tabular-nums">Rs. {{ $money($category_sum) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($category_totals->isNotEmpty())
                <p @class(['mt-4 text-sm font-semibold', $categories_match_grand_total ? 'text-emerald-700' : 'text-red-700'])>
                    @if ($categories_match_grand_total)
                        Category total matches grand total.
                    @else
                        Warning: category total does not match grand total.
                    @endif
                </p>
            @endif
        </x-lms.data-shell>

        <x-lms.data-shell title="By person">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Person</th>
                        <th class="pb-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    <tr>
                        <td class="py-3 pr-4 font-medium">Sir Saleem Shaheen</td>
                        <td class="py-3 text-right font-mono tabular-nums">Rs. {{ $money($person_totals['saleem'] ?? 0) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 pr-4 font-medium">Muhammad Adeel</td>
                        <td class="py-3 text-right font-mono tabular-nums">Rs. {{ $money($person_totals['adeel'] ?? 0) }}</td>
                    </tr>
                </tbody>
            </table>
        </x-lms.data-shell>
    </div>
@endsection
