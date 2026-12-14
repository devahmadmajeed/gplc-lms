@extends('layouts.app')
@section('title', 'Bulk semester tuition — '.config('app.name'))
@section('heading', 'Bulk semester tuition')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Post semester tuition (section bulk)">
        <form
            method="post"
            action="{{ route('fees.generate.bulk.store') }}"
            class="grid gap-4"
            id="fee-generate-bulk-form"
            x-data="feeGenerateBulkForm(@js($feeGenerateInitial))"
            @submit="validateSubmit($event)"
        >
            @csrf

            <div class="space-y-4">
                <div class="grid gap-4 md:grid-cols-3">
                    <label class="block">
                        <span class="mb-1.5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-[11px] font-bold text-white">1</span>
                            Academic year
                        </span>
                        <select
                            x-model="academicYearId"
                            @change="onYearChange()"
                            class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25"
                        >
                            <option value="">Select year…</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}">{{ $year->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-[11px] font-bold text-white">2</span>
                            Semester
                        </span>
                        <select
                            x-model="semesterKey"
                            @change="onSemesterChange()"
                            class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25"
                            :disabled="!academicYearId"
                        >
                            <option value="">Select semester…</option>
                            <template x-for="opt in semesterOptions" :key="opt.key">
                                <option :value="opt.key" x-text="opt.label"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-[11px] font-bold text-white">3</span>
                            Section
                        </span>
                        <select
                            name="batch_id"
                            x-model="batchId"
                            @change="onBatchChange()"
                            class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm transition focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25"
                            :disabled="!semesterKey"
                        >
                            <option value="">Select section…</option>
                            <template x-for="b in sectionBatches" :key="b.id">
                                <option :value="b.id" x-text="b.label"></option>
                            </template>
                        </select>
                        @error('batch_id')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                </div>
            </div>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface-muted/40 px-4 py-3">
                <input
                    type="checkbox"
                    name="include_transferred"
                    value="1"
                    class="mt-0.5 rounded border-border text-accent focus:ring-accent"
                    x-model="includeTransferred"
                    @change="onBatchChange()"
                >
                <span class="text-sm text-ink">
                    <span class="font-semibold">Include transferred students</span>
                    <span class="mt-0.5 block text-xs font-normal text-ink-muted">Show students who were promoted to the next semester so you can post or correct tuition on their previous semester record (e.g. Semester I).</span>
                </span>
            </label>

            <div class="grid gap-4 md:grid-cols-2 md:items-end">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Total fee (same for every student in this section)</span>
                    <input
                        type="text"
                        name="tuition_total"
                        inputmode="numeric"
                        autocomplete="off"
                        class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                        placeholder="e.g. 10000 or 10,000.00"
                        x-model="baseTuition"
                        required
                    >
                    @error('tuition_total')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>
                <label class="block">
                    <input type="date" name="due_on" class="w-full max-w-xs rounded-xl border border-border px-3 py-2 text-sm" value="{{ old('due_on', now()->toDateString()) }}">
                </label>
            </div>

            <div class="overflow-hidden rounded-xl border border-border">
                <div class="border-b border-border bg-surface-muted/60 px-4 py-3" x-show="batchId" x-cloak>
                    <input
                        type="search"
                        class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm outline-none transition focus:border-accent focus:ring-1 focus:ring-accent"
                        placeholder="Search by name or roll number…"
                        x-model="q"
                        autocomplete="off"
                        :disabled="!batchId"
                    >
                </div>
                <div class="border-b border-border bg-surface-muted/60 px-4 py-3 text-xs text-ink-muted" x-show="batchId && loading" x-cloak>
                    Loading students…
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border text-sm">
                        <thead class="bg-surface-muted/50 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            <tr>
                                <th class="px-4 py-3">Roll no.</th>
                                <th class="px-4 py-3">Student name</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 tabular-nums">Total fees</th>
                                <th class="px-4 py-3">Concession (amount)</th>
                                <th class="px-4 py-3 tabular-nums">Final fee</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/80 bg-surface">
                            <template x-for="row in filteredRows" :key="row.student_id">
                                <tr>
                                    <td class="px-4 py-3 tabular-nums text-ink" x-text="row.roll_display && row.roll_display !== '—' ? row.roll_display : '—'"></td>
                                    <td class="px-4 py-3 font-medium text-ink" x-text="row.full_name"></td>
                                    <td class="px-4 py-3 text-xs text-ink-muted" x-text="enrollmentStatusLabel(row)"></td>
                                    <td class="px-4 py-3 tabular-nums text-ink" x-text="totalFeesDisplay()"></td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            :name="'concessions[' + row.student_id + ']'"
                                            x-model="row.concession"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            class="w-full min-w-[6rem] rounded-lg border border-border px-2 py-1.5 text-sm tabular-nums"
                                            placeholder="0"
                                        >
                                    </td>
                                    <td class="px-4 py-3 font-semibold tabular-nums text-ink" x-text="rowFinalDisplay(row)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-border px-4 py-4 text-center text-xs text-ink-muted" x-show="!batchId"></p>
                <p class="border-t border-border px-4 py-4 text-center text-xs text-ink-muted" x-show="batchId && !loading && rows.length > 0 && filteredRows.length === 0" x-cloak>
                    No students match this search.
                </p>
                <p class="border-t border-border px-4 py-4 text-center text-xs text-ink-muted" x-show="batchId && !loading && rows.length === 0" x-cloak>
                    <span x-show="includeTransferred">No active or transferred students in this section.</span>
                    <span x-show="!includeTransferred">No active students in this section. Turn on “Include transferred students” to post tuition for a previous semester.</span>
                </p>
                @error('concessions')
                    <p class="border-t border-border px-4 py-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white" :disabled="!batchId || loading">
                    Post bulk semester tuition
                </button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
