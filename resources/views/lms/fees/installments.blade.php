@extends('layouts.app')
@section('title', 'Semester installments — '.config('app.name'))
@section('heading', 'Semester installments')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Semester installment ledger">
        <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Batch</span>
                <select name="batch_id" class="rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">All</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((string) $batchId === (string) $batch->id)>{{ $batch->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Filter</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead><tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted"><th class="pb-2 pr-4">Student</th><th class="pb-2 pr-4">Title</th><th class="pb-2 pr-4">Due</th><th class="pb-2 pr-4">Amount</th><th class="pb-2 pr-4">Paid</th><th class="pb-2 pr-4">Status</th><th class="pb-2 text-right">Update</th></tr></thead>
                <tbody>
                    @forelse ($charges as $charge)
                        <tr class="border-b border-border/70">
                            <td class="py-2 pr-4">{{ $charge->student->full_name }}</td>
                            <td class="py-2 pr-4">{{ $charge->title }}</td>
                            <td class="py-2 pr-4">@date($charge->due_on)</td>
                            <td class="py-2 pr-4">{{ \App\Support\MoneyAmount::formatMoneyDisplay($charge->amount) }}</td>
                            <td class="py-2 pr-4">{{ \App\Support\MoneyAmount::formatMoneyDisplay($charge->paid_amount) }}</td>
                            <td class="py-2 pr-4">{{ ucfirst($charge->status) }}</td>
                            <td class="py-2 text-right">
                                <form method="post" action="{{ route('fees.installments.update') }}" class="inline-flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="charge_id" value="{{ $charge->id }}">
                                    <input type="date" name="due_on" value="{{ optional($charge->due_on)->toDateString() ?: now()->toDateString() }}" class="rounded border border-border px-2 py-1 text-xs">
                                    <input type="number" step="1" min="0" name="amount" value="@moneyInput($charge->amount)" class="w-24 rounded border border-border px-2 py-1 text-xs">
                                    <button class="rounded border border-border px-2 py-1 text-xs font-semibold text-ink">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-ink-muted">No semester installments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $charges->links() }}</div>
    </x-lms.data-shell>
@endsection
