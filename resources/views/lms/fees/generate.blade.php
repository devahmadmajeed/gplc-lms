@extends('layouts.app')
@section('title', 'Generate semester fee — '.config('app.name'))
@section('heading', 'Generate semester fee')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Post semester tuition (individual)">
        <p class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-950">
            <strong>Student already in Semester II?</strong> Choose <strong>Semester I</strong> in step 2, search the student, and pick the row marked <strong>Transferred</strong> — or open them in <strong>Operations → Student workspace</strong> and use <strong>Post semester fee</strong> on their Semester I enrollment.
        </p>
        <form
            method="post"
            action="{{ route('fees.generate.store') }}"
            class="grid gap-4 md:grid-cols-2"
            id="fee-generate-form"
            x-data="feeGenerateForm(@js($feeGenerateInitial))"
            @submit="validateSubmit($event)"
        >
            @csrf
            <input type="hidden" name="student_id" :value="studentId || ''">
            <input type="hidden" name="batch_id" :value="batchId || ''">

            <div class="space-y-4 md:col-span-2">
                <div class="grid gap-4 md:grid-cols-2">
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
                </div>
            </div>

            <label class="block md:col-span-2">
                <span class="mb-1.5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-[11px] font-bold text-white">3</span>
                    Student
                </span>
                <div class="overflow-hidden rounded-xl border border-border bg-surface shadow-inner">
                    <div class="flex flex-col gap-2 border-b border-border bg-surface-muted/60 px-3 py-2.5 sm:flex-row sm:items-center">
                        <select
                            x-model="filterBatchId"
                            @change="onFilterBatchChange()"
                            class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm sm:max-w-xs"
                        >
                            <option value="">All sections</option>
                            <template x-for="b in sectionBatches" :key="b.id">
                                <option :value="b.id" x-text="b.label"></option>
                            </template>
                        </select>
                        <input
                            type="search"
                            class="min-w-0 flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm outline-none transition focus:border-accent focus:ring-1 focus:ring-accent"
                            placeholder="Search by roll no. or name…"
                            x-model="q"
                            autocomplete="off"
                        >
                    </div>
                    <ul class="max-h-52 min-h-[8rem] divide-y divide-border/70 overflow-y-auto text-sm">
                        <template x-for="row in students" :key="row.student_id + '-' + row.batch_id">
                            <li>
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left transition hover:bg-surface-muted"
                                    :class="{ 'bg-accent/12 font-semibold text-ink': String(studentId) === String(row.student_id) && String(batchId) === String(row.batch_id) }"
                                    @click="pick(row)"
                                >
                                    <span class="min-w-0 truncate" x-text="rowLabel(row)"></span>
                                    <span class="flex shrink-0 flex-wrap items-center justify-end gap-1">
                                        <span
                                            x-show="String(row.enrollment_status ?? '') === 'transferred'"
                                            x-cloak
                                            class="rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-muted"
                                        >Transferred</span>
                                        <span
                                            x-show="row.has_semester_tuition"
                                            x-cloak
                                            class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800"
                                        >Fees posted</span>
                                    </span>
                                </button>
                            </li>
                        </template>
                        <li x-show="!loading && students.length === 0 && q.trim() !== ''" x-cloak class="px-3 py-6 text-center text-xs text-ink-muted">
                            No students match your search.
                        </li>
                        <li x-show="!loading && students.length === 0 && q.trim() === ''" class="px-3 py-6 text-center text-xs text-ink-muted" x-cloak>
                            Select the <strong>semester above first</strong> (e.g. Semester I), then search. A student now in Semester II still appears here as <strong>Transferred</strong> under their old Semester I section.
                        </li>
                        <li x-show="loading" class="px-3 py-6 text-center text-xs text-ink-muted">
                            Loading students…
                        </li>
                    </ul>
                </div>
                <p x-show="selectedLabel" x-cloak class="mt-2 text-sm text-ink">
                    Selected: <span class="font-semibold" x-text="selectedLabel"></span>
                </p>
                <div x-show="isEditMode" x-cloak class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                    This student already has semester tuition posted. Adjust the amounts below to update existing fee lines.
                </div>
                @error('student_id')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @error('batch_id')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </label>

            <label class="block md:max-w-xs md:col-span-2">
                <input type="date" name="due_on" class="w-full max-w-xs rounded-xl border border-border px-3 py-2 text-sm" value="{{ old('due_on', now()->toDateString()) }}">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition total (before discount)</span>
                <input
                    type="text"
                    name="tuition_total"
                    id="fee_generate_tuition"
                    inputmode="numeric"
                    autocomplete="off"
                    class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                    placeholder="e.g. 10000 or 10,000.00"
                    x-model="tuition"
                    @input="onTuitionOrDiscountInput()"
                    required
                >
                @error('tuition_total')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Discount (amount)</span>
                <input
                    type="text"
                    name="discount_amount"
                    inputmode="numeric"
                    autocomplete="off"
                    class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                    placeholder="0"
                    x-model="discount"
                    @input="onTuitionOrDiscountInput()"
                >
                @error('discount_amount')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </label>

            <div class="rounded-xl border border-border bg-surface-muted/40 px-4 py-3 md:col-span-2">
                <p class="mt-1 text-lg font-semibold tabular-nums text-ink" x-text="finalDisplay()"></p>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-border bg-surface-muted/30 p-4 md:col-span-2">
                <input
                    type="checkbox"
                    name="as_semester_installments"
                    value="1"
                    id="fee_generate_installments"
                    class="mt-1 rounded border-border text-accent focus:ring-accent"
                    x-model="asInstallments"
                    @change="onToggleInstallments()"
                    :disabled="isEditMode"
                >
                <span>
                    <span class="block text-sm font-semibold text-ink">Post as three semester installments</span>
                    <span x-show="isEditMode" x-cloak class="mt-1 block text-xs text-ink-muted">Required when editing an existing semester tuition posting.</span>
                </span>
            </label>

            <div class="grid gap-4 md:col-span-2 md:grid-cols-3" x-show="asInstallments" x-cloak>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Installment 1</span>
                    <input type="text" name="installment_1" inputmode="numeric" class="w-full rounded-xl border border-border px-3 py-2 text-sm tabular-nums" x-model="inst1" @input="onInstallmentInput()">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Installment 2</span>
                    <input type="text" name="installment_2" inputmode="numeric" class="w-full rounded-xl border border-border px-3 py-2 text-sm tabular-nums" x-model="inst2" @input="onInstallmentInput()">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Installment 3</span>
                    <input type="text" name="installment_3" inputmode="numeric" class="w-full rounded-xl border border-border px-3 py-2 text-sm tabular-nums" x-model="inst3" @input="onInstallmentInput()">
                </label>
                @error('installment_1')
                    <p class="md:col-span-3 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white" x-text="isEditMode ? 'Update semester tuition' : 'Post semester tuition'"></button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
