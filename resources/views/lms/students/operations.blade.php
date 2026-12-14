@extends('layouts.app')

@section('title', 'Student workspace — '.config('app.name'))
@section('heading', 'Student workspace')
@section('content')
    @php
        $enrollment = $student?->currentEnrollment;
        $batch = $enrollment?->batch;
        $studentPhotoUrl = $student?->picturePublicUrl();
    @endphp

    <div
        @if ($canReceiveFees)
            x-data="receiveFeesModal({
                dueFormUrl: @js(str_replace('999999999', '__ID__', route('fees.receipts.due-form', ['student' => 999999999]))),
                studentsUrl: @js(route('students.operations.search', [], false)),
            })"
            @receive-fees.window="openFor($event.detail)"
        @endif
    >
        <x-lms.data-shell title="Single student operations">
            <div
                class="space-y-8"
                x-data="studentOperationsPage({
                    searchUrl: @js($searchUrl),
                    operationsUrl: @js($operationsUrl),
                    selectedStudentId: @js($student?->id),
                    initialQ: @js($student?->full_name ?? ''),
                })"
                x-init="init()"
            >
                <div class="relative max-w-2xl" @click.outside="closePicker()">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Find student</span>
                        <div class="flex gap-2">
                            <input
                                type="search"
                                class="lms-select min-w-0 flex-1 rounded-xl border-2 border-accent/50 bg-white py-3 pl-4 pr-4 text-sm font-medium text-ink shadow-sm outline-none transition placeholder:font-normal placeholder:text-ink-muted/80 focus:border-accent focus:ring-4 focus:ring-accent/20"
                                placeholder="Type roll no. or student name (min. 2 characters)…"
                                x-model="q"
                                @input="onSearchInput()"
                                @focus="onSearchFocus()"
                                autocomplete="off"
                            >
                            <button
                                type="button"
                                x-show="selectedStudentId"
                                x-cloak
                                class="shrink-0 rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-ink"
                                @click="clearStudent()"
                            >
                                Clear
                            </button>
                        </div>
                    </label>

                    <div
                        x-show="pickerOpen"
                        x-cloak
                        class="absolute z-20 mt-2 max-h-72 w-full overflow-y-auto rounded-xl border-2 border-accent/30 bg-surface py-1 shadow-float ring-1 ring-black/5"
                    >
                        <template x-for="row in students" :key="row.student_id">
                            <button
                                type="button"
                                class="flex w-full flex-col gap-0.5 px-4 py-3 text-left transition hover:bg-accent-soft"
                                :class="{ 'bg-accent/15': String(selectedStudentId) === String(row.student_id) }"
                                @mousedown.prevent="pick(row)"
                            >
                                <span class="text-sm font-medium text-ink" x-text="rowPrimary(row)"></span>
                                <span
                                    x-show="rowOutstanding(row)"
                                    class="text-xs font-semibold tabular-nums text-amber-800"
                                    x-text="rowOutstanding(row)"
                                ></span>
                                <span
                                    x-show="row.section_label"
                                    class="text-xs text-ink-muted"
                                    x-text="row.section_label"
                                ></span>
                            </button>
                        </template>
                        <p x-show="searchLoading" class="px-4 py-3 text-center text-sm text-ink-muted">Searching…</p>
                        <p x-show="!searchLoading && (q || '').trim().length >= 2 && students.length === 0 && !searchError" x-cloak class="px-4 py-3 text-center text-sm text-ink-muted">
                            No students match your search.
                        </p>
                        <p x-show="searchError" x-cloak class="px-4 py-3 text-center text-sm font-medium text-red-700" x-text="searchError"></p>
                    </div>
                    <p x-show="searchError && !pickerOpen" x-cloak class="mt-2 text-sm font-medium text-red-700" x-text="searchError"></p>
                </div>

                @if ($student && $hub)
                    <div class="space-y-8 border-t border-border pt-8">
                        <div class="flex flex-wrap items-start gap-4 rounded-2xl border border-border bg-surface-muted/20 p-4 sm:p-5">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-full border border-border bg-surface ring-1 ring-black/5">
                                @if ($studentPhotoUrl)
                                    <img src="{{ $studentPhotoUrl }}" alt="" class="h-full w-full object-cover" width="64" height="64" loading="lazy" decoding="async">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xl font-bold text-ink-muted">
                                        {{ mb_strtoupper(mb_substr($student->full_name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-xl font-bold text-ink">{{ $student->full_name }}</h2>
                                <p class="mt-1 text-sm text-ink-muted">
                                    @if ($enrollment && $batch)
                                        Roll {{ \App\Support\StudentRoll::display($hub['headerRoll'] ?? $enrollment->roll_no) }}
                                        · {{ $batch->displayLabel() }}
                                    @else
                                        No active class enrollment
                                    @endif
                                </p>
                                @if (! $student->is_active)
                                    <p class="mt-2 text-sm font-medium text-amber-800">This student is inactive.</p>
                                @endif
                            </div>
                            <div class="w-full shrink-0 rounded-xl border border-border bg-surface px-4 py-3 sm:w-auto sm:min-w-[10rem]">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Outstanding</p>
                                <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-ink">
                                    {{ \App\Support\MoneyAmount::formatMoneyDisplay($hub['totals']['outstanding'] ?? 0) }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">Quick actions</h3>
                            <div class="flex flex-wrap gap-2">
                                @if ($canReceiveFees)
                                    <button
                                        type="button"
                                        class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover"
                                        @click="$dispatch('receive-fees', { studentId: {{ $student->id }}, studentName: @js($student->full_name) })"
                                    >
                                        Receive fees
                                    </button>
                                @endif
                                @if ($canAccessStudents)
                                    <a href="{{ route('students.fee-record', $student) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Fee ledger
                                    </a>
                                    <a href="{{ route('students.show', $student) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Profile
                                    </a>
                                    <a href="{{ route('students.progress', $student) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        View academic progress
                                    </a>
                                    <a href="{{ route('students.edit', $student) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Edit details
                                    </a>
                                    <a href="{{ route('students.accounts.index', ['q' => $student->full_name]) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Portal account
                                    </a>
                                @endif
                                @if ($canAccessFees)
                                    <a href="{{ route('fees.update') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Update fee
                                    </a>
                                    <a href="{{ route('fees.edit-funds') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                        Edit funds
                                    </a>
                                @endif
                                <a href="{{ route('students.transfers', ['student' => $student->id]) }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                    Batch transfer
                                </a>
                                <a href="{{ route('students.section-transfer') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
                                    Section transfer
                                </a>
                            </div>
                        </div>

                        @if (count($student->enrollments) > 0)
                            <div>
                                <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">Enrollments</h3>
                                <ul class="divide-y divide-border rounded-xl border border-border bg-surface text-sm">
                                    @foreach ($student->enrollments as $en)
                                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                            <div class="min-w-0">
                                                <span class="font-medium text-ink">{{ $en->batch?->displayLabel() ?? '—' }}</span>
                                                <span class="mt-0.5 block text-xs text-ink-muted">
                                                    Roll {{ \App\Support\StudentRoll::display($en->roll_no) }}
                                                    · {{ ucfirst($en->status) }}
                                                </span>
                                            </div>
                                            @if ($canAccessFees && $en->batch_id)
                                                <a
                                                    href="{{ route('fees.generate', ['student_id' => $student->id, 'batch_id' => $en->batch_id]) }}"
                                                    class="shrink-0 rounded-lg border border-accent/30 bg-accent-soft px-3 py-1.5 text-xs font-semibold text-accent hover:bg-accent-soft/80"
                                                >
                                                    Post semester fee
                                                </a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">
                                Package details
                                @if (($hub['packageYear'] ?? '') !== '—')
                                    <span class="font-normal normal-case text-ink-muted">({{ $hub['packageYear'] }})</span>
                                @endif
                            </h3>
                            <div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
                                @include('lms.students.partials.package-details-table', [
                                    'packageDetailsRows' => $hub['packageDetailsRows'] ?? [],
                                ])
                            </div>
                        </div>
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                        Search for a student above to view their enrollments, fee package, and quick actions.
                    </p>
                @endif
            </div>
        </x-lms.data-shell>

        @if ($canReceiveFees)
            @include('lms.students.partials.receive-fees-modal')
            @include('lms.fees.partials.open-receipt-print-tab')
        @endif
    </div>
@endsection
