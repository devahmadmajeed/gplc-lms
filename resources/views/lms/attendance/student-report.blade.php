@extends('layouts.app')
@section('title', 'Student attendance report — '.config('app.name'))
@section('heading', 'Student attendance report')
@section('container_class', 'max-w-[92rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ staff_route('attendance.report') }}" class="text-sm font-semibold text-accent">← Attendance reports</a>
        <a href="{{ staff_route('attendance.index') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Mark attendance</a>
    </div>

    <x-lms.data-shell title="Student attendance — all subjects">
        <form
            method="get"
            action="{{ staff_route('attendance.report.student') }}"
            class="mb-6 grid gap-4"
            x-data="challansStudentPicker(@js([
                'studentsUrl' => staff_route('attendance.report.student.students'),
                'batchId' => $batchId ?? '',
                'studentId' => $studentId ?? '',
                'selectedLabel' => $selectedLabel ?? '',
                'liveTarget' => 'lms-student-attendance-results',
                'activePreset' => $activePreset ?? 'this_month',
            ]))"
            x-init="if (selectedLabel) { q = selectedLabel; }"
            @keydown.escape.window="closeDropdown()"
        >
            <label class="block max-w-xl">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class <span class="font-normal normal-case text-ink-muted">— optional filter</span></span>
                <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" x-model="batchId" @change="onBatchChange()">
                    <option value="">All sections</option>
                    @foreach ($batches as $batchOption)
                        <option value="{{ $batchOption->id }}" @selected((string) ($batchId ?? '') === (string) $batchOption->id)>{{ $batchOption->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="relative max-w-xl" @click.outside="closeDropdown()">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                    <input type="hidden" name="student_id" :value="studentId || ''">
                    <input
                        type="search"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/25"
                        placeholder="Search by roll no. or name…"
                        x-model="q"
                        @input="onSearchInput()"
                        @focus="onFocus()"
                        @keydown.enter.prevent
                        autocomplete="off"
                    >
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
                    <button type="button" class="ml-2 font-semibold text-accent hover:text-accent-hover" @click="clearStudent()">Clear</button>
                </p>
                <p x-show="!studentId && !batchId && (q || '').trim() === ''" class="mt-2 text-xs text-ink-muted">
                    Type a roll no. or name to search all students, or pick a class to browse its list.
                </p>
            </div>

            <input type="hidden" name="preset" :value="activePreset || ''">

            <div class="flex flex-wrap gap-2">
                @php
                    $presets = [
                        'semester' => 'Semester',
                        'today' => 'Today',
                        'yesterday' => 'Yesterday',
                        'this_week' => 'This week',
                        'last_7_days' => 'Last 7 days',
                        'this_month' => 'This month',
                    ];
                @endphp
                @foreach ($presets as $presetKey => $presetLabel)
                    <button
                        type="button"
                        @click="setPreset('{{ $presetKey }}')"
                        :class="activePreset === '{{ $presetKey }}'
                            ? 'rounded-lg border border-accent bg-accent px-3 py-1.5 text-xs font-semibold text-white shadow-sm'
                            : 'rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent'"
                    >
                        {{ $presetLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <label class="block min-w-[10rem]">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">From</span>
                    <input type="date" name="from" value="{{ $selectedFrom }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm">
                </label>
                <label class="block min-w-[10rem]">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">To</span>
                    <input type="date" name="to" value="{{ $selectedTo }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm">
                </label>
                <button type="button" @click="applyCustomRange()" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Apply custom range</button>
            </div>
        </form>

        <div id="lms-student-attendance-results">
            @include('lms.attendance.partials.student-report-results')
        </div>
    </x-lms.data-shell>
@endsection
