@extends('layouts.app')
@section('title', 'Challans — '.config('app.name'))
@section('heading', 'Challans')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Individual student challan">
        <form
            method="post"
            action="{{ route('fees.challans.print-individual') }}"
            target="_blank"
            class="grid gap-4"
            x-data="challansStudentPicker({ studentsUrl: @js(route('fees.challans.students')), todayDueOn: @js(now()->toDateString()), initialDueOn: @js(old('due_on', now()->toDateString())) })"
            x-init="recalcChallanTotal()"
            @input="if ($event.target.matches('.challan-fee-input')) recalcChallanTotal()"
            @change="if ($event.target.matches('.challan-fee-input')) recalcChallanTotal()"
            @keydown.escape.window="closeDropdown()"
        >
            @csrf
            <label class="block max-w-xl">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester (batch) <span class="font-normal normal-case text-ink-muted">— optional filter</span></span>
                <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" x-model="batchId" @change="onBatchChange()">
                    <option value="">All sections</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="relative max-w-xl" @click.outside="closeDropdown()">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                    <input type="hidden" name="student_id" :value="studentId || ''">
                    <div class="relative">
                        <input
                            type="search"
                            class="w-full rounded-xl border border-border bg-surface py-2.5 pl-3 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/25"
                            :class="studentId ? 'pr-10' : 'pr-3'"
                            placeholder="Search by roll no. or name…"
                            x-model="q"
                            @input="onSearchInput()"
                            @focus="onFocus()"
                            @keydown.enter.prevent
                            autocomplete="off"
                        >
                        <button
                            type="button"
                            x-show="studentId"
                            x-cloak
                            class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-xl text-lg leading-none text-ink-muted transition hover:bg-surface-muted hover:text-ink"
                            aria-label="Clear selected student"
                            @click="clearStudent({ reload: true })"
                        >&times;</button>
                    </div>
                </label>

                <div
                    x-show="open"
                    x-cloak
                    class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-border bg-surface py-1 shadow-lg ring-1 ring-black/5"
                >
                    <template x-for="row in students" :key="row.student_id">
                        <button
                            type="button"
                            class="flex w-full px-3 py-2.5 text-left text-sm transition hover:bg-surface-muted"
                            :class="{ 'bg-accent/10 font-semibold text-ink': String(studentId) === String(row.student_id) }"
                            @mousedown.prevent="pick(row)"
                            x-text="rowLabel(row)"
                        ></button>
                    </template>
                    <p x-show="loading" class="px-3 py-2.5 text-center text-xs text-ink-muted">Searching…</p>
                    <p x-show="!loading && ((q || '').trim() !== '' || batchId) && students.length === 0" x-cloak class="px-3 py-2.5 text-center text-xs text-ink-muted">
                        No students match your search.
                    </p>
                </div>

                <p x-show="selectedLabel && studentId" x-cloak class="mt-2 text-xs text-ink-muted">
                    Selected: <span class="font-semibold text-ink" x-text="selectedLabel"></span>
                    <button type="button" class="ml-2 font-semibold text-accent hover:text-accent-hover" @click="clearStudent({ reload: true })">Clear</button>
                </p>
                <p x-show="!studentId && !batchId && (q || '').trim() === ''" class="mt-2 text-xs text-ink-muted">
                    Type a roll no. or name to search all students, or pick a section to browse its list.
                </p>
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Registration fee</span><input type="number" step="1" min="0" name="registration_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition fee</span><input type="number" step="1" min="0" name="tuition_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">College fund</span><input type="number" step="1" min="0" name="college_fund" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">PU fee</span><input type="number" step="1" min="0" name="pu_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Pakistan Bar Council fee</span><input type="number" step="1" min="0" name="pakistan_bar_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fine</span><input type="number" step="1" min="0" name="fine" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Exam fee</span><input type="number" step="1" min="0" name="exam_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="0"></label>
                <div class="flex flex-col justify-end rounded-xl border border-accent/25 bg-accent-soft/40 px-4 py-3 md:col-span-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Total</p>
                    <p class="mt-0.5 font-mono text-xl font-bold tabular-nums text-ink" x-text="fmtMoney(challanTotal)"></p>
                </div>
                <label class="block md:col-span-3">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment due date</span>
                    <input x-ref="manualDueOn" x-model="dueOn" type="date" name="due_on" class="max-w-xs w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="{{ old('due_on', now()->toDateString()) }}">
                </label>
            </div>
            <button type="submit" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink" :disabled="!studentId || !batchId">Print challan (new tab)</button>
        </form>
    </x-lms.data-shell>

    <x-lms.data-shell title="Whole batch (semester) challans" class="mt-6">
        <form method="post" action="{{ route('fees.challans.print-batch') }}" target="_blank" class="grid gap-4">
            @csrf
            <label class="block max-w-xl">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester (batch)</span>
                <select name="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">— Select —</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block max-w-xl">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition installment (this semester)</span>
                <select name="installment" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    @foreach ([1 => '1st installment — dues through installment 1', 2 => '2nd installment — half of total remaining tuition', 3 => '3rd installment — dues through installment 3'] as $value => $label)
                        <option value="{{ $value }}" @selected((int) old('installment', 1) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-[11px] text-ink-muted">The 2nd installment challan is half of the total unpaid tuition, in whole rupees. An odd rupee stays on this challan (10003 becomes 5002 now and 5001 left).</span>
            </label>
            <label class="block max-w-xs">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment due date</span>
                <input type="date" name="due_on" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="{{ old('due_on', now()->toDateString()) }}">
            </label>
            <button type="submit" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Print all challans (new tab)</button>
        </form>
    </x-lms.data-shell>
@endsection
