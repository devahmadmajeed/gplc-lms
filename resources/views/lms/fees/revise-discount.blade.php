@extends('layouts.app')
@section('title', 'Revise discount — '.config('app.name'))
@section('heading', 'Revise discount')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Set semester discount on list fee">
        <form
            method="post"
            action="{{ route('fees.revise-discount.store') }}"
            class="space-y-5"
            x-data="feeReviseDiscountForm(@js($feeReviseInitial))"
            @submit="validateSubmit($event)"
        >
            @csrf
            <input type="hidden" name="student_id" :value="studentId || ''">
            <template x-for="sem in semesters" :key="'enrollment-' + sem.batch_id">
                <input type="hidden" :name="'enrollment_ids[' + sem.batch_id + ']'" :value="sem.enrollment_id">
            </template>

            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                <div class="overflow-hidden rounded-xl border border-border bg-surface shadow-inner">
                    <div class="border-b border-border bg-surface-muted/60 px-3 py-2.5">
                        <input
                            type="search"
                            class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm outline-none transition focus:border-accent focus:ring-1 focus:ring-accent"
                            placeholder="Search by roll no. or name…"
                            x-model="q"
                            autocomplete="off"
                            autofocus
                        >
                    </div>
                    <ul class="max-h-52 min-h-[8rem] divide-y divide-border/70 overflow-y-auto text-sm">
                        <template x-for="row in students" :key="row.student_id + '-' + row.batch_id">
                            <li>
                                <button
                                    type="button"
                                    class="w-full px-3 py-2.5 text-left transition hover:bg-surface-muted"
                                    :class="{ 'bg-accent/12 font-semibold text-ink': String(studentId) === String(row.student_id) }"
                                    @click="pick(row)"
                                    x-text="rowLabel(row)"
                                ></button>
                            </li>
                        </template>
                        <li x-show="!loading && students.length === 0 && q.trim() !== ''" x-cloak class="px-3 py-6 text-center text-xs text-ink-muted">
                            No students match your search.
                        </li>
                        <li x-show="!loading && students.length === 0 && q.trim() === ''" class="px-3 py-6 text-center text-xs text-ink-muted" x-cloak>
                            Type a name or roll no. to search students.
                        </li>
                        <li x-show="loading" class="px-3 py-6 text-center text-xs text-ink-muted">
                            Loading students…
                        </li>
                    </ul>
                </div>
                <p x-show="selectedLabel" x-cloak class="mt-2 text-sm text-ink">
                    Selected: <span class="font-semibold" x-text="selectedLabel"></span>
                </p>
                @error('student_id')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </label>

            <div x-show="semesters.length > 0" x-cloak class="block">
                <div class="mb-1.5 flex items-center justify-between gap-3">
                    <span class="block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semesters to revise</span>
                    <button type="button" class="text-xs font-semibold text-accent hover:text-accent-hover" @click="toggleAllSemesters()">
                        <span x-text="allSemestersSelected ? 'Clear all' : 'Select all'"></span>
                    </button>
                </div>
                <div class="space-y-2 rounded-xl border border-border/80 bg-surface p-3">
                    <template x-for="sem in semesters" :key="sem.batch_id">
                        <label class="flex items-start gap-3 rounded-lg border border-border/70 px-3 py-2.5 text-sm hover:bg-surface-muted/50">
                            <input
                                type="checkbox"
                                name="batch_ids[]"
                                class="mt-0.5 rounded border-border text-accent focus:ring-accent/40"
                                :value="String(sem.batch_id)"
                                :checked="isSemesterSelected(sem.batch_id)"
                                @change="toggleSemester(sem.batch_id)"
                            >
                            <span class="min-w-0">
                                <span class="block font-semibold text-ink" x-text="sem.label"></span>
                                <span class="block text-xs text-ink-muted">
                                    Gross <span class="font-mono" x-text="sem.gross_display ?? '—'"></span>
                                    · Concession <span class="font-mono" x-text="sem.discount_display ?? '—'"></span>
                                    · Final <span class="font-mono" x-text="sem.final_display ?? '—'"></span>
                                    · Paid <span class="font-mono" x-text="sem.paid_total_display ?? '0'"></span>
                                </span>
                            </span>
                        </label>
                    </template>
                </div>
                @error('batch_ids')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @error('batch_ids.*')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="selectedSemesters.length > 0" x-cloak class="rounded-xl border border-border/80 bg-surface-muted/30 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Selected semester tuition (combined)</p>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">List fee (gross)</dt>
                        <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="formatMoney(totalGross)"></dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Current concession</dt>
                        <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="formatMoney(totalCurrentDiscount)"></dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Current final fee</dt>
                        <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="formatMoney(totalCurrentFinal)"></dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Paid so far</dt>
                        <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="formatMoney(totalPaid)"></dd>
                    </div>
                </dl>
                <ul class="mt-3 divide-y divide-border/70 rounded-xl border border-border bg-surface">
                    <template x-for="sem in selectedSemesters" :key="'selected-' + sem.batch_id">
                        <li class="flex flex-wrap items-center justify-between gap-3 px-3 py-2.5 text-sm">
                            <div class="min-w-0">
                                <span class="font-semibold text-ink" x-text="sem.label"></span>
                            </div>
                            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 text-xs">
                                <span class="text-ink-muted">Gross <span class="font-mono font-semibold text-ink" x-text="sem.gross_display ?? '—'"></span></span>
                                <span class="text-ink-muted">Concession <span class="font-mono font-semibold text-ink" x-text="sem.discount_display ?? '—'"></span></span>
                                <span class="text-ink-muted">Final <span class="font-mono font-semibold text-ink" x-text="sem.final_display ?? '—'"></span></span>
                                <span class="text-ink-muted">Paid <span class="font-mono font-semibold text-emerald-800" x-text="sem.paid_total_display ?? '0'"></span></span>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="grid gap-4 rounded-xl border border-border/80 bg-surface-muted/30 p-4 md:grid-cols-3">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">New discount type</span>
                    <select name="discount_mode" x-model="discountMode" @change="onDiscountModeChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                        <option value="percentage">Percentage of list fee</option>
                        <option value="amount">Fixed amount</option>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">New discount value</span>
                    <input
                        type="text"
                        name="discount_value"
                        x-model="discountValue"
                        @input="onDiscountValueInput()"
                        :inputmode="discountMode === 'percentage' ? 'decimal' : 'numeric'"
                        :placeholder="discountMode === 'percentage' ? 'e.g. 10' : 'Whole amount'"
                        autocomplete="off"
                        class="lms-no-number-spinner w-full rounded-xl border border-border px-3 py-2 text-sm tabular-nums"
                        required
                    >
                    @error('discount_value')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>
                <div class="rounded-xl border border-border bg-surface px-3 py-2.5 text-xs text-ink-muted">
                    <p><span class="font-semibold text-ink">Preview:</span></p>
                    <p x-show="discountMode === 'percentage'">Concession: <span class="font-mono font-semibold text-ink" x-text="Number(previewPercent || 0).toFixed(2) + '%'"></span></p>
                    <p>Discount amount: <span class="font-mono font-semibold text-ink" x-text="formatMoney(previewAmount)"></span></p>
                    <p class="mt-1">New final fee: <span class="font-mono font-semibold text-ink" x-text="formatMoney(previewFinal)"></span></p>
                    <p x-show="previewDelta !== 0" class="mt-1" :class="previewDelta > 0 ? 'text-amber-800' : 'text-emerald-800'">
                        Change vs current: <span class="font-mono font-semibold" x-text="(previewDelta > 0 ? '+' : '') + formatMoney(previewDelta)"></span>
                    </p>
                </div>
            </div>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Reason <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                <textarea name="reason" rows="3" class="w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="Reason for revision (optional)">{{ old('reason') }}</textarea>
            </label>

            <div>
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Revise discount</button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
