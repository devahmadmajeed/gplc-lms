@php
    $activeChallanId = $activeChallanId ?? null;
    $search = $search ?? '';
    $isEdit = isset($enquiryChallan);
    $searchAction = $isEdit
        ? route('interviews.challans.edit', $enquiryChallan)
        : route('interviews.challans.create');
@endphp

<x-lms.data-shell title="Saved interview challans" class="mt-6">
    <form
        method="get"
        action="{{ $searchAction }}"
        class="mb-4 grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto]"
        x-data="lmsLiveFilterForm('lms-challan-results')"
        @submit.prevent="submitNow()"
    >
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Search saved challans</span>
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Applicant name or challan no."
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                autocomplete="off"
                @input="queueSubmit()"
                @search="queueSubmit()"
                @keydown.enter.prevent="submitNow()"
            >
        </label>
        <div class="flex items-end gap-2">
            @if ($search !== '')
                <a href="{{ $searchAction }}" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:text-ink">Clear</a>
            @endif
            <span x-show="pending" x-cloak class="self-center text-xs font-medium text-ink-muted">Updating…</span>
        </div>
    </form>

    <div id="lms-challan-results">
        @include('lms.interviews.partials.interview-challan-saved-results')
    </div>
</x-lms.data-shell>
