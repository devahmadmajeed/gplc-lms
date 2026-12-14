@extends('layouts.app')
@section('title', 'Receipts — '.config('app.name'))
@section('heading', 'Receipts')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.fees.partials.open-receipt-print-tab')

    <form
        method="get"
        action="{{ route('fees.receipts') }}"
        class="mb-10 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5"
        x-data="receiptsStudentPicker({
            studentsUrl: @js(route('fees.receipts.students')),
            studentId: @js((string) ((int) ($filterStudentId ?? 0))),
            selectedLabel: @js($receiptSelectedStudentLabel ?? ''),
        })"
        @keydown.escape.window="closeDropdown()"
    >
        <div class="rounded-2xl border-2 border-accent/35 bg-gradient-to-br from-accent-soft/70 via-surface to-surface p-4 shadow-card ring-1 ring-accent/10 sm:p-6">
            <div
                class="relative"
                @click.outside="closeDropdown()"
                :class="open ? 'rounded-xl ring-4 ring-accent/15' : ''"
            >
                <label class="block">
                    <span class="mb-2 block text-sm font-bold text-ink">Student</span>
                    <input type="hidden" name="student_id" :value="studentId || 0">
                    <div class="relative">
                        <input
                            type="search"
                            class="lms-select w-full rounded-xl border-2 border-accent/50 bg-white py-3.5 pl-4 pr-12 text-base font-medium text-ink shadow-sm outline-none transition placeholder:font-normal placeholder:text-ink-muted/80 focus:border-accent focus:ring-4 focus:ring-accent/20"
                            placeholder="Type roll no. or student name…"
                            x-model="q"
                            @input="onSearchInput()"
                            @focus="onFocus()"
                            autocomplete="off"
                            autofocus
                        >
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4 text-accent/70" aria-hidden="true">
                            <svg class="h-5 w-5 transition" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </div>
                </label>

                <div
                    x-show="open"
                    x-cloak
                    class="absolute z-30 mt-2 max-h-80 w-full overflow-y-auto rounded-xl border-2 border-accent/30 bg-surface py-1 shadow-float ring-1 ring-black/5"
                >
                    <template x-for="row in students" :key="row.student_id">
                        <button
                            type="button"
                            class="flex w-full flex-col gap-0.5 px-4 py-3 text-left transition hover:bg-accent-soft"
                            :class="{ 'bg-accent/15': String(studentId) === String(row.student_id) }"
                            @mousedown.prevent="pick(row)"
                        >
                            <span class="text-base font-medium text-ink" x-text="rowPrimary(row)"></span>
                            <span
                                x-show="rowOutstanding(row)"
                                class="text-xs font-semibold tabular-nums text-amber-800"
                                x-text="rowOutstanding(row)"
                            ></span>
                        </button>
                    </template>
                    <p x-show="loading" class="px-4 py-3 text-center text-sm text-ink-muted">Searching…</p>
                    <p x-show="!loading && (q || '').trim() !== '' && students.length === 0" x-cloak class="px-4 py-3 text-center text-sm text-ink-muted">
                        No students match your search.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <label class="lg:col-span-4">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Receipt date (for the next save)</span>
                <input
                    type="date"
                    name="receipt_paid_on"
                    value="{{ old('receipt_paid_on', $defaultPaidOn ?? now()->toDateString()) }}"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm"
                >
            </label>

            <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-8 lg:justify-end">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50" :disabled="!studentId">Load unpaid lines</button>
                @if (! empty($filterStudentId))
                    <a href="{{ route('fees.receipts') }}" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Clear student</a>
                @endif
                <a href="{{ route('fees.receipts.history') }}" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm hover:bg-surface-muted">Receipts history</a>
            </div>
        </div>
    </form>

    @if (! empty($filterStudentId) && $selectedStudent === null)
        <x-lms.data-shell title="Student not found">
            <p class="text-sm text-ink-muted">This student is not in your institute or the id is invalid.</p>
        </x-lms.data-shell>
    @elseif ($selectedStudent)
        <x-lms.data-shell title="Record payment — {{ $selectedStudent->full_name }}">
            @include('lms.fees.partials.receipt-record-payment', [
                'inModal' => false,
            ])
        </x-lms.data-shell>
    @endif
@endsection
