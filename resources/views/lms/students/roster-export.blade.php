@extends('layouts.app')

@section('title', 'Download student roster — '.config('app.name'))
@section('heading', 'Download student roster')
@section('content')
    <div class="mb-6">
        <a href="{{ route('students.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to all students</a>
    </div>

    @php
        $feeOrphans = (bool) ($feeOrphans ?? false);
        $feeOrphanInstituteCount = (int) ($feeOrphanInstituteCount ?? 0);
        $idxFeeOrphans = $feeOrphans ? ['fee_orphans' => 1] : [];
        $filterParams = array_filter(array_merge([
            'status' => $status,
            'q' => $q,
            'gender' => $gender ?? '',
            'batch_id' => $batchId,
        ], $feeOrphans ? ['fee_orphans' => 1] : []), fn ($v) => $v !== null && $v !== '');
        $selectedColumns = old('columns', $defaultKeys);
    @endphp

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Show:</span>
        <a
            href="{{ route('students.roster-export', array_merge(array_filter(['status' => 'active', 'q' => $q, 'gender' => $gender ?? '', 'batch_id' => $batchId]), $idxFeeOrphans)) }}"
            class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? 'active') === 'active' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
        >Active</a>
        <a
            href="{{ route('students.roster-export', array_merge(array_filter(['status' => 'inactive', 'q' => $q, 'gender' => $gender ?? '', 'batch_id' => $batchId]), $idxFeeOrphans)) }}"
            class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? '') === 'inactive' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
        >Inactive</a>
        <a
            href="{{ route('students.roster-export', array_merge(array_filter(['status' => 'all', 'q' => $q, 'gender' => $gender ?? '', 'batch_id' => $batchId]), $idxFeeOrphans)) }}"
            class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? '') === 'all' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
        >All</a>
    </div>

    @include('lms.partials.student-roster-filters', [
        'action' => route('students.roster-export'),
        'resetUrl' => route('students.roster-export', array_merge(['status' => $status], $idxFeeOrphans)),
        'q' => $q,
        'gender' => $gender ?? '',
        'batchId' => $batchId,
        'batchesForFilter' => $batchesForFilter,
        'hiddenFields' => array_merge(['status' => $status], $idxFeeOrphans),
    ])

    <x-lms.data-shell title="Excel export">
        <form
            method="post"
            action="{{ route('students.roster-export.download') }}"
            class="space-y-6"
            x-data="{
                defaultKeys: @js($defaultKeys),
                setAll(checked) {
                    this.$root.querySelectorAll('input[name=\'columns[]\']').forEach((el) => { el.checked = checked; });
                },
                resetDefaults() {
                    this.setAll(false);
                    this.defaultKeys.forEach((key) => {
                        const el = this.$root.querySelector(`input[name='columns[]'][value='${key}']`);
                        if (el) {
                            el.checked = true;
                        }
                    });
                },
            }"
        >
            @csrf
            @foreach ($filterParams as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <div class="rounded-xl border border-border bg-surface-muted/30 p-4 sm:p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="setAll(true)" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink-muted shadow-sm hover:bg-surface-muted">
                            Select all
                        </button>
                        <button type="button" @click="setAll(false)" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink-muted shadow-sm hover:bg-surface-muted">
                            Clear all
                        </button>
                        <button type="button" @click="resetDefaults()" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent shadow-sm hover:bg-surface-muted">
                            Reset to defaults
                        </button>
                    </div>
                </div>

                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($columnLabels as $key => $label)
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-transparent px-2 py-1.5 text-sm hover:border-border hover:bg-surface">
                            <input
                                type="checkbox"
                                name="columns[]"
                                value="{{ $key }}"
                                class="mt-0.5 rounded border-border text-accent focus:ring-accent"
                                @checked(in_array($key, $selectedColumns, true))
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @disabled($matchCount === 0)
                >
                    Download Excel
                </button>
                <a href="{{ route('students.index') }}" class="rounded-xl border border-border bg-surface px-6 py-2.5 text-sm font-semibold text-ink-muted shadow-sm hover:bg-surface-muted">
                    Cancel
                </a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
