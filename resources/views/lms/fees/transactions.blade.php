@extends('layouts.app')
@section('title', 'Transactions — '.config('app.name'))
@section('heading', 'Transaction history')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Ledger transactions">
        <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Quick filter</span>
                <select name="period" class="rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">Custom / all</option>
                    <option value="last_7_days" @selected(($preset ?? '') === 'last_7_days')>Last 7 days</option>
                    <option value="last_15_days" @selected(($preset ?? '') === 'last_15_days')>Last 15 days</option>
                    <option value="last_month" @selected(($preset ?? '') === 'last_month')>Last month</option>
                    <option value="semester" @selected(($preset ?? '') === 'semester')>Current semester</option>
                </select>
            </label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">From</span><input type="date" name="from" value="{{ $from ?? now()->toDateString() }}" class="rounded-xl border border-border px-3 py-2 text-sm"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">To</span><input type="date" name="to" value="{{ $to ?? now()->toDateString() }}" class="rounded-xl border border-border px-3 py-2 text-sm"></label>
            <button class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Apply</button>
            <a href="{{ route('fees.transactions') }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Clear</a>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead><tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted"><th class="pb-2 pr-4">When</th><th class="pb-2 pr-4">Student</th><th class="pb-2 pr-4">Type</th><th class="pb-2 pr-4">Description</th><th class="pb-2 pr-4">Debit</th><th class="pb-2 pr-4">Credit</th></tr></thead>
                <tbody>
                    @forelse ($entries as $e)
                        <tr class="border-b border-border/70">
                            <td class="py-2 pr-4">{{ \Illuminate\Support\Carbon::parse($e->occurred_at)->toDateTimeString() }}</td>
                            <td class="py-2 pr-4">{{ $e->student_name }}</td>
                            <td class="py-2 pr-4">{{ $e->entry_type }}</td>
                            <td class="py-2 pr-4">{{ $e->description }}</td>
                            <td class="py-2 pr-4">@money((float) $e->debit)</td>
                            <td class="py-2 pr-4">@money((float) $e->credit)</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-muted">No transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $entries->links() }}</div>
    </x-lms.data-shell>
@endsection
