@extends('layouts.app')
@section('title', 'Edit funds — '.config('app.name'))
@section('heading', 'Edit funds')
@section('content')
    @include('lms.partials.flash-alerts')

    <div
        class="space-y-6"
        x-data="editFundsForm(@js($editFundsInitial))"
        @keydown.escape.window="closeDropdown()"
    >
        <div class="mb-2 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5">
            <div class="rounded-2xl border-2 border-accent/35 bg-gradient-to-br from-accent-soft/70 via-surface to-surface p-4 shadow-card ring-1 ring-accent/10 sm:p-6">
                <div
                    class="relative"
                    @click.outside="closeDropdown()"
                    :class="open ? 'rounded-xl ring-4 ring-accent/15' : ''"
                >
                    <label class="block">
                        <span class="mb-2 block text-sm font-bold text-ink">Student</span>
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
                        class="absolute z-50 mt-2 max-h-80 w-full overflow-y-auto rounded-xl border-2 border-accent/30 bg-surface py-1 shadow-float ring-1 ring-black/5"
                    >
                        <template x-for="row in students" :key="row.student_id">
                            <button
                                type="button"
                                class="flex w-full px-4 py-3 text-left text-base transition hover:bg-accent-soft"
                                :class="{ 'bg-accent/15 font-semibold text-ink': String(studentId) === String(row.student_id) }"
                                @mousedown.prevent="pick(row)"
                                x-text="rowLabel(row)"
                            ></button>
                        </template>
                        <p x-show="loading" class="px-4 py-3 text-center text-sm text-ink-muted">Searching…</p>
                        <p x-show="!loading && (q || '').trim() !== '' && students.length === 0" x-cloak class="px-4 py-3 text-center text-sm text-ink-muted">
                            No students match your search.
                        </p>
                    </div>
                </div>

                <div
                    x-show="studentId && selectedLabel"
                    x-cloak
                    class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-accent/25 bg-accent-soft/40 px-4 py-3"
                >
                    <p class="text-sm text-ink">
                        <span class="font-semibold uppercase tracking-wide text-accent">Selected</span>
                        <span class="mx-2 text-ink-muted">·</span>
                        <span class="font-semibold" x-text="selectedLabel"></span>
                        <span x-show="selectedSection" class="mt-0.5 block text-xs font-medium text-ink-muted sm:mt-0 sm:inline sm:before:content-['·_']" x-text="selectedSection"></span>
                    </p>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm transition hover:border-accent hover:text-accent"
                        @click="clearStudent()"
                    >
                        Clear
                    </button>
                </div>

                <p x-show="!studentId" class="mt-3 text-xs text-ink-muted">
                    Type at least 2 characters to search by roll no. or name.
                </p>
            </div>
        </div>

        <x-lms.data-shell title="Posted fund charges" :contentOverflow="true" :flushTable="true">
            <p x-show="!studentId" class="px-4 py-8 text-center text-sm text-ink-muted sm:px-5">
                Search and select a student to view and edit their fund charges.
            </p>

            <p x-show="studentId && chargesLoading" x-cloak class="px-4 py-8 text-center text-sm text-ink-muted sm:px-5">Loading fund charges…</p>

            <p x-show="studentId && !chargesLoading && charges.length === 0" x-cloak class="px-4 py-8 text-center text-sm text-ink-muted sm:px-5">
                No posted fund charges on file for this student.
            </p>

            <div x-show="studentId && !chargesLoading && charges.length > 0" x-cloak class="overflow-x-auto">
                <table class="w-full min-w-[40rem] border-collapse border border-border text-left text-sm">
                    <thead>
                        <tr class="bg-surface-muted/70 text-xs uppercase tracking-wide text-ink-muted">
                            <th class="border border-border px-4 py-3 font-semibold sm:px-5">Fund</th>
                            <th class="border border-border px-4 py-3 text-right font-semibold sm:px-5">Paid</th>
                            <th class="border border-border px-4 py-3 text-right font-semibold sm:px-5">Due</th>
                            <th class="border border-border px-4 py-3 font-semibold sm:px-5">Fund amount</th>
                            <th class="border border-border px-4 py-3 font-semibold sm:px-5">Status</th>
                            <th class="border border-border px-4 py-3 text-right font-semibold sm:px-5">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="charge in charges" :key="charge.id">
                            <tr class="bg-surface transition hover:bg-surface-muted/20">
                                <td class="border border-border px-4 py-3 font-medium text-ink sm:px-5" x-text="charge.fund_name"></td>
                                <td class="border border-border px-4 py-3 text-right font-mono tabular-nums text-ink sm:px-5" x-text="charge.paid_display"></td>
                                <td class="border border-border px-4 py-3 text-right font-mono tabular-nums text-ink sm:px-5" x-text="charge.remaining_display"></td>
                                <td class="border border-border px-4 py-3 sm:px-5">
                                    <template x-if="charge.editable">
                                        <div>
                                            <input
                                                type="text"
                                                name="amount"
                                                :form="'edit-fund-' + charge.id"
                                                :value="String(Math.round(charge.edit_amount))"
                                                class="w-full min-w-[6.5rem] rounded-lg border border-border bg-surface px-2.5 py-2 font-mono text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                                                required
                                            >
                                            <p
                                                x-show="charge.paid > 0"
                                                class="mt-1 text-[11px] leading-snug text-ink-muted"
                                                x-text="'Min ' + charge.min_amount_display"
                                            ></p>
                                        </div>
                                    </template>
                                    <template x-if="!charge.editable">
                                        <span class="font-mono tabular-nums text-ink" x-text="charge.amount_display"></span>
                                    </template>
                                </td>
                                <td class="border border-border px-4 py-3 sm:px-5">
                                    <span
                                        class="inline-flex rounded-md border px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide"
                                        :class="{
                                            'border-sky-200 bg-sky-100 text-sky-900': charge.status === 'open',
                                            'border-amber-200 bg-amber-100 text-amber-950': charge.status === 'partial',
                                            'border-emerald-200 bg-emerald-100 text-emerald-900': charge.status === 'paid',
                                            'border-border bg-surface-muted text-ink-muted': !['open', 'partial', 'paid'].includes(charge.status),
                                        }"
                                        x-text="charge.status"
                                    ></span>
                                </td>
                                <td class="border border-border px-4 py-3 text-right align-middle sm:px-5">
                                    <template x-if="charge.editable || charge.deletable">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <form
                                                x-show="charge.editable"
                                                method="post"
                                                :action="charge.update_url"
                                                :id="'edit-fund-' + charge.id"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="_return" value="edit-funds">
                                                <input type="hidden" name="amount_basis" value="total">
                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                                                >
                                                    Save
                                                </button>
                                            </form>
                                            <form
                                                x-show="charge.deletable"
                                                method="post"
                                                :action="charge.destroy_url"
                                                class="inline"
                                                onsubmit="return confirm('Remove this fund charge from the ledger?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="_return" value="edit-funds">
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </template>
                                    <template x-if="!charge.editable && !charge.deletable">
                                        <span class="text-xs text-ink-muted">—</span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-lms.data-shell>
    </div>
@endsection
