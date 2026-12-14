@php
    $hiddenFields = $hiddenFields ?? [];
    $showGender = $showGender ?? true;
    $searchPlaceholder = $searchPlaceholder ?? 'Name, roll no., admission no., CNIC, phone…';
    $resetUrl = $resetUrl ?? url()->current();
    $liveTarget = $liveTarget ?? 'lms-live-results';
    $sectionLabel = $sectionLabel ?? 'Section';
    $sectionSelectWidth = $sectionSelectWidth ?? 'w-[18rem]';
    $searchInGenderRow = (bool) ($searchInGenderRow ?? false);
@endphp

<form
    method="get"
    action="{{ $action }}"
    class="mb-6 space-y-4 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5"
    x-data="lmsLiveFilterForm('{{ $liveTarget }}')"
    @submit.prevent="submitNow()"
>
    @foreach ($hiddenFields as $name => $value)
        @if ($value !== null && $value !== '')
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="flex flex-wrap items-end gap-3">
        <label class="block {{ $sectionSelectWidth }} max-w-full shrink-0">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">{{ $sectionLabel }}</span>
            <select
                name="batch_id"
                class="w-full max-w-none rounded-xl border border-border bg-surface px-3 py-2 text-sm whitespace-nowrap"
                @change="submitNow()"
            >
                <option value="">All sections</option>
                @foreach ($batchesForFilter as $batch)
                    <option value="{{ $batch->id }}" @selected((int) ($batchId ?? 0) === (int) $batch->id)>
                        {{ $batch->displayLabel() }}
                    </option>
                @endforeach
            </select>
        </label>
        @unless ($searchInGenderRow)
            <label class="block min-w-[12rem] flex-1">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    @if ($autofocusSearch ?? false) autofocus @endif
                    @input="queueSubmit()"
                    @search="queueSubmit()"
                    @keydown.enter.prevent="submitNow()"
                    autocomplete="off"
                >
            </label>
        @endunless
        <a href="{{ $resetUrl }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Reset</a>
        <span x-show="pending" x-cloak class="self-center text-xs font-medium text-ink-muted">Updating…</span>
    </div>

    @if ($showGender)
        <div class="flex flex-wrap items-end gap-4 border-t border-border pt-4">
            <span class="pb-2 text-xs font-semibold uppercase text-ink-muted">Gender</span>
            <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-sm text-ink">
                <input
                    type="radio"
                    name="gender"
                    value=""
                    class="border-border text-accent focus:ring-accent"
                    @change="submitNow()"
                    @checked(blank($gender))
                >
                All
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-sm text-ink">
                <input
                    type="radio"
                    name="gender"
                    value="male"
                    class="border-border text-accent focus:ring-accent"
                    @change="submitNow()"
                    @checked(($gender ?? '') === 'male')
                >
                Male
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-sm text-ink">
                <input
                    type="radio"
                    name="gender"
                    value="female"
                    class="border-border text-accent focus:ring-accent"
                    @change="submitNow()"
                    @checked(($gender ?? '') === 'female')
                >
                Female
            </label>
            @if ($searchInGenderRow)
                <label class="ml-auto block w-[18rem] max-w-full shrink-0 sm:w-[20rem]">
                    <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $q }}"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                        @if ($autofocusSearch ?? false) autofocus @endif
                        @input="queueSubmit()"
                        @search="queueSubmit()"
                        @keydown.enter.prevent="submitNow()"
                        autocomplete="off"
                    >
                </label>
            @endif
        </div>
    @endif
</form>
