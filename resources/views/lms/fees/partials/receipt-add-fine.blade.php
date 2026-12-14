<div class="no-print mt-8 rounded-2xl border border-rose-200/80 bg-rose-50/40 p-5">
    <h2 class="text-sm font-bold uppercase tracking-wide text-rose-900">Add fine to this receipt</h2>
    <p class="mt-1 text-sm text-rose-950/80">The fine is added to this receipt only. The receipt total and printout update; tuition lines are not changed.</p>

    <form method="post" action="{{ route('fees.receipts.add-fine', $payment) }}" class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end">
        @csrf
        <label class="block shrink-0 sm:w-40">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Fine amount</span>
            <input
                type="text"
                inputmode="numeric"
                name="fine_amount"
                value="{{ old('fine_amount') }}"
                placeholder="500"
                autocomplete="off"
                required
                class="lms-no-number-spinner w-full rounded-xl border border-border bg-white px-3 py-2 text-right font-mono text-sm tabular-nums focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
            >
            @error('fine_amount')
                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </label>
        <label class="block min-w-0 flex-1">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Reason (optional)</span>
            <input
                type="text"
                name="fine_reason"
                value="{{ old('fine_reason') }}"
                maxlength="255"
                placeholder="e.g. Late fee, library penalty"
                class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
            >
        </label>
        <button type="submit" class="shrink-0 rounded-xl bg-rose-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-800">
            Add fine
        </button>
    </form>
</div>
