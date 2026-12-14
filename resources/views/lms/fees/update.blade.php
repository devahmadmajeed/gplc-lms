@extends('layouts.app')
@section('title', 'Update fee — '.config('app.name'))
@section('heading', 'Update fee')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Update current semester tuition">
        <form
            method="post"
            action="{{ route('fees.update.store') }}"
            class="space-y-5"
            x-data="feeUpdateForm(@js($feeUpdateInitial))"
            @submit="validateSubmit($event)"
        >
            @csrf
            <input type="hidden" name="student_id" :value="studentId || ''">
            <input type="hidden" name="batch_id" :value="batchId || ''">
            <input type="hidden" name="academic_year_id" :value="academicYearId || ''">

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
                                    :class="{ 'bg-accent/12 font-semibold text-ink': String(studentId) === String(row.student_id) && String(batchId) === String(row.batch_id) }"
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
                @error('batch_id')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </label>

            <div
                x-show="tuitionLoading || tuitionSummary.found"
                x-cloak
                class="rounded-xl border border-border/80 bg-surface-muted/30 p-4"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Current semester tuition</p>
                <p x-show="tuitionLoading" class="mt-2 text-sm text-ink-muted">Loading tuition details…</p>
                <template x-if="!tuitionLoading && tuitionSummary.found">
                    <div class="mt-3 space-y-3">
                        <p x-show="tuitionSummary.placement_label" class="text-sm font-semibold text-ink" x-text="tuitionSummary.placement_label"></p>
                        <dl class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Total fee (list)</dt>
                                <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="tuitionSummary.gross_display ?? '—'"></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Concession</dt>
                                <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="tuitionSummary.discount_display ?? '—'"></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Final semester fee</dt>
                                <dd class="mt-1 font-mono font-semibold tabular-nums text-ink" x-text="tuitionSummary.final_display ?? '—'"></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Remaining tuition</dt>
                                <dd class="mt-1 font-mono text-base font-bold tabular-nums text-ink" x-text="tuitionSummary.remaining_tuition_display ?? '0'"></dd>
                            </div>
                        </dl>
                        <ul x-show="tuitionSummary.installments && tuitionSummary.installments.length" class="divide-y divide-border/70 rounded-xl border border-border bg-surface">
                            <template x-for="(row, idx) in tuitionSummary.installments" :key="idx">
                                <li class="flex flex-wrap items-center justify-between gap-3 px-3 py-2.5 text-sm">
                                    <div>
                                        <span class="font-medium text-ink" x-text="row.title"></span>
                                        <span x-show="row.due_on" class="ml-2 text-xs text-ink-muted" x-text="'Due ' + row.due_on"></span>
                                    </div>
                                    <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 text-xs">
                                        <span class="text-ink-muted">Amount <span class="font-mono font-semibold tabular-nums text-ink" x-text="row.amount_display"></span></span>
                                        <span class="text-ink-muted">Paid <span class="font-mono font-semibold tabular-nums text-ink" x-text="row.paid_display"></span></span>
                                        <span class="text-ink-muted">Due <span class="font-mono font-semibold tabular-nums text-ink" x-text="row.remaining_display"></span></span>
                                        <span class="rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-muted" x-text="row.status"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>

            <div class="grid gap-4 rounded-xl border border-border/80 bg-surface-muted/30 p-4 md:grid-cols-3">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Discount type</span>
                    <select name="discount_mode" x-model="discountMode" @change="onDiscountModeChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                        <option value="amount">Amount</option>
                        <option value="percentage">Percentage</option>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Discount value</span>
                    <input
                        type="text"
                        name="discount_value"
                        x-model="discountValue"
                        @input="onDiscountValueInput()"
                        :inputmode="discountMode === 'percentage' ? 'decimal' : 'numeric'"
                        :placeholder="discountMode === 'percentage' ? 'e.g. 12.5' : 'Whole amount'"
                        autocomplete="off"
                        class="lms-no-number-spinner w-full rounded-xl border border-border px-3 py-2 text-sm tabular-nums"
                        required
                    >
                </label>
                <div class="rounded-xl border border-border bg-surface px-3 py-2.5 text-xs text-ink-muted">
                    <p><span class="font-semibold text-ink">Auto preview:</span></p>
                    <p x-show="discountMode === 'amount'">Amount: <span class="font-mono" x-text="Number(previewAmount || 0).toFixed(0)"></span></p>
                    <p x-show="discountMode === 'percentage'">Percent: <span class="font-mono" x-text="Number(previewPercent || 0).toFixed(2) + '%'"></span></p>
                    <p class="mt-1">Percentage is calculated on total fee (list) (<span class="font-mono font-semibold" x-text="tuitionSummary.gross_display ?? tuitionSummary.total_tuition_display ?? '0'"></span>). Amount applied cannot exceed remaining tuition (<span class="font-mono font-semibold" x-text="tuitionSummary.remaining_tuition_display ?? '0'"></span>).</p>
                </div>
            </div>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Reason <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                <textarea name="reason" rows="3" class="w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="Reason for discount approval (optional)">{{ old('reason') }}</textarea>
            </label>

            <div>
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Apply discount update</button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
