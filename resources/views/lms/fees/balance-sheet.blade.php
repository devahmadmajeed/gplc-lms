@extends('layouts.app')
@section('title', 'Balance sheet — '.config('app.name'))
@section('heading', 'Balance sheet')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Filters">
        <form
            method="get"
            class="space-y-4"
            x-data="lmsSemesterPlacementPickers(@js($filterInitial))"
        >
            <div class="grid gap-4 md:grid-cols-3">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Academic year</span>
                    <select
                        x-model="academicYearId"
                        @change="onYearChange()"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    >
                        <option value="">All years</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}">{{ $year->title }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="academic_year_id" :value="academicYearId">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester</span>
                    <select
                        x-model="semesterKey"
                        @change="onSemesterChange()"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                        :disabled="!academicYearId"
                    >
                        <option value="">All semesters</option>
                        <template x-for="opt in semesterOptions" :key="opt.key">
                            <option :value="opt.key" x-text="opt.label"></option>
                        </template>
                    </select>
                    <input type="hidden" name="semester_key" :value="semesterKey">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Section</span>
                    <select
                        name="batch_id"
                        x-model="batchId"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                        :disabled="!semesterKey"
                    >
                        <option value="">All sections</option>
                        <template x-for="b in sectionBatches" :key="b.id">
                            <option :value="b.id" x-text="b.label"></option>
                        </template>
                    </select>
                </label>
            </div>
            <div class="flex flex-wrap items-end gap-3 border-t border-border pt-4">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">From</span>
                    <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-border px-3 py-2 text-sm">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">To</span>
                    <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-border px-3 py-2 text-sm">
                </label>
                <button type="submit" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Apply</button>
                <a href="{{ route('fees.balance-sheet') }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Reset</a>
            </div>
        </form>
        @if ($hasPlacementFilter && $filterLabel !== '')
            <p class="mt-3 text-sm text-ink-muted">
                Showing totals for <span class="font-semibold text-ink">{{ $filterLabel }}</span>
            </p>
        @endif
    </x-lms.data-shell>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-lms.data-shell :title="$hasPlacementFilter ? 'Total charges (filtered)' : 'Total charges (institute)'">
            <p class="text-2xl font-semibold tabular-nums">@money($totals['charges'])</p>
        </x-lms.data-shell>
        <x-lms.data-shell title="Total collected">
            <p class="text-2xl font-semibold tabular-nums text-emerald-700">@money($totals['paid'])</p>
        </x-lms.data-shell>
        <x-lms.data-shell :title="$hasPlacementFilter ? 'Outstanding (filtered)' : 'Outstanding (institute-wide)'">
            <p class="text-2xl font-semibold tabular-nums text-amber-700">@money($totals['outstanding'])</p>
        </x-lms.data-shell>
        <x-lms.data-shell title="Outstanding on filtered charges">
            <p class="text-2xl font-semibold tabular-nums text-amber-800">@money($totals['outstanding_in_scope'])</p>
        </x-lms.data-shell>
        <x-lms.data-shell title="Posted charges — active students">
            <p class="text-2xl font-semibold tabular-nums text-ink">@money($totals['charges_active_students'])</p>
        </x-lms.data-shell>
    </div>
@endsection
