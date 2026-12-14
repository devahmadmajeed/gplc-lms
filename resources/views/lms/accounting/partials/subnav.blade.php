@php
    $money = fn ($amount) => \App\Support\MoneyAmount::formatMoneyDisplay($amount);
    $dateParam = $dateInput ?? null;
    $dateQuery = filled($dateParam) ? ['date' => $dateParam] : [];
    $monthParam = $monthInput ?? null;
    $monthQuery = filled($monthParam) ? ['month' => $monthParam] : [];
@endphp
<nav class="mb-5 flex flex-wrap gap-2 border-b border-border pb-4">
    <a href="{{ route('accounting.day-close', $dateQuery) }}" @class([
        'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
        'border-accent bg-accent text-white shadow-sm' => ($accountsNav ?? '') === 'day-close',
        'border-border bg-surface text-ink hover:border-accent hover:text-accent' => ($accountsNav ?? '') !== 'day-close',
    ])>Daily closing</a>
    <a href="{{ route('accounting.balance', $dateQuery) }}" @class([
        'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
        'border-accent bg-accent text-white shadow-sm' => ($accountsNav ?? '') === 'balance',
        'border-border bg-surface text-ink hover:border-accent hover:text-accent' => ($accountsNav ?? '') !== 'balance',
    ])>Add balance</a>
    <a href="{{ route('accounting.categories') }}" @class([
        'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
        'border-accent bg-accent text-white shadow-sm' => ($accountsNav ?? '') === 'categories',
        'border-border bg-surface text-ink hover:border-accent hover:text-accent' => ($accountsNav ?? '') !== 'categories',
    ])>Categories</a>
    <a href="{{ route('accounting.expenses', $monthQuery) }}" @class([
        'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
        'border-accent bg-accent text-white shadow-sm' => ($accountsNav ?? '') === 'report',
        'border-border bg-surface text-ink hover:border-accent hover:text-accent' => ($accountsNav ?? '') !== 'report',
    ])>Monthly report</a>
</nav>
