@extends('layouts.app')
@section('title', 'Sessional marksheet — '.config('app.name'))
@section('heading', 'Sessional marksheet')
@section('container_class', 'max-w-[96rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Sessional marksheet">
        <form
            method="get"
            action="{{ staff_route('marksheets.index') }}"
            class="mb-6 space-y-5"
            id="marksheet-filter-form"
        >
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                    <select name="batch_id" id="marksheet-batch-id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" required>
                        <option value="">— Select class —</option>
                        @foreach ($batches as $batchOption)
                            <option value="{{ $batchOption->id }}" @selected((string) ($batchId ?? '') === (string) $batchOption->id)>{{ $batchOption->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Subject</span>
                    <select name="subject_id" id="marksheet-subject-id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" required>
                        <option value="">— Select subject —</option>
                    </select>
                </label>
                @if (! ($isTeacher ?? false) && $sheetReady && ($requiresFinalizeSheet ?? false))
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Sheet</span>
                        <select name="sheet" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                            <option value="final" @selected(($isFinalSheet ?? true))>Finalize sheet (official)</option>
                            @foreach ($subjectTeachers as $teacherId)
                                <option value="{{ $teacherId }}" @selected((int) ($ownerTeacherUserId ?? 0) === (int) $teacherId)>
                                    {{ $teacherOptions->get($teacherId)?->name ?? ('Teacher #'.$teacherId) }} working sheet
                                    @if (($teacherSheetSummaries[$teacherId]['has_marks'] ?? false)) · saved @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Load sheet</button>
            </div>
        </form>

        <script>
            (() => {
                const subjectsByBatch = @json($subjectsByBatch);
                const initialBatchId = @json($batchId !== null ? (string) $batchId : '');
                const initialSubjectId = @json($subjectId !== null ? (string) $subjectId : '');
                const batchSelect = document.getElementById('marksheet-batch-id');
                const subjectSelect = document.getElementById('marksheet-subject-id');
                if (!batchSelect || !subjectSelect) {
                    return;
                }

                const refillSubjects = (preserveSelection) => {
                    const batchId = String(batchSelect.value || '');
                    const list = subjectsByBatch[batchId] ?? [];
                    let html = '<option value="">— Select subject —</option>';

                    if (!batchId) {
                        html = '<option value="">— Select class first —</option>';
                    } else if (list.length === 0) {
                        html = '<option value="">— No subjects available —</option>';
                    } else {
                        list.forEach((subject) => {
                            html += `<option value="${String(subject.id)}">${subject.name}</option>`;
                        });
                    }

                    subjectSelect.innerHTML = html;

                    if (preserveSelection && initialSubjectId && batchId === initialBatchId) {
                        subjectSelect.value = initialSubjectId;
                    } else {
                        subjectSelect.value = '';
                    }
                };

                batchSelect.addEventListener('change', () => refillSubjects(false));
                refillSubjects(true);
            })();
        </script>

        @if ($sheetReady)
            <form
                method="post"
                action="{{ staff_route('marksheets.store') }}"
                class="border-t border-border pt-5"
                @submit="if (!validateMarks()) $event.preventDefault()"
                x-data="sessionalMarksheetForm(@js([
                    'components' => collect($components)->map(fn ($c) => [
                        'key' => $c['key'],
                        'label' => $c['label'],
                        'short_label' => $c['short_label'],
                        'weight' => $c['weight'],
                    ])->values()->all(),
                    'savedMarks' => $savedMarks ?? [],
                    'teacherMarksByOwner' => $teacherMarksByOwner ?? [],
                    'teacherSheetSummaries' => collect($teacherSheetSummaries ?? [])->mapWithKeys(
                        fn ($row, $id) => [(string) $id => [
                            'has_marks' => (bool) ($row['has_marks'] ?? false),
                            'name' => (string) ($row['name'] ?? ('Teacher #'.$id)),
                        ]]
                    )->all(),
                    'students' => collect($students)->map(fn ($s) => [
                        'student_id' => $s['student_id'],
                        'attendance_pct' => $s['attendance_pct'],
                    ])->values()->all(),
                ]))"
            >
                @csrf
                <input type="hidden" name="batch_id" value="{{ $batchId }}">
                <input type="hidden" name="subject_id" value="{{ $subjectId }}">
                <input type="hidden" name="sheet" value="{{ ($isFinalSheet ?? true) ? 'final' : ($ownerTeacherUserId ?? 'final') }}">

                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink">{{ $batch?->displayLabel() }} · {{ $subject?->name }}</p>
                        <p class="mt-1 text-sm font-medium text-ink">
                            @if ($isFinalSheet ?? false)
                                <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">Finalize sheet (official)</span>
                            @elseif ($requiresFinalizeSheet ?? false)
                                <span class="rounded-lg bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-900 ring-1 ring-amber-200">
                                    Working sheet — {{ $teacherOptions->get($ownerTeacherUserId)?->name ?? 'Teacher' }}
                                </span>
                            @endif
                        </p>
                        @if (($teacherNamesLabel ?? '') !== '')
                            <p class="mt-1 text-sm font-medium text-ink">
                                Teacher:
                                <span class="font-semibold">{{ $teacherNamesLabel }}</span>
                            </p>
                        @endif
                    </div>
                    <div class="ml-auto flex flex-wrap justify-end gap-2">
                        @if (! ($isTeacher ?? false) && ($isFinalSheet ?? false) && ($requiresFinalizeSheet ?? false))
                            @foreach ($subjectTeachers as $teacherId)
                                <button
                                    type="button"
                                    class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50"
                                    @click="loadTeacherMarks('{{ $teacherId }}')"
                                    @disabled(! ($teacherSheetSummaries[$teacherId]['has_marks'] ?? false))
                                    title="{{ ($teacherSheetSummaries[$teacherId]['has_marks'] ?? false) ? 'Copy this teacher\'s working sheet into the finalize form' : 'This teacher has not saved a working sheet yet' }}"
                                >Load {{ $teacherOptions->get($teacherId)?->name }} marks</button>
                            @endforeach
                        @endif
                        <button type="submit" class="rounded-xl border border-border bg-surface px-5 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Save marks</button>
                        <button
                            type="submit"
                            name="layout"
                            value="summary"
                            formaction="{{ staff_route('marksheets.print') }}"
                            formtarget="_blank"
                            class="rounded-xl border border-accent/40 bg-accent-soft px-5 py-2.5 text-sm font-semibold text-accent hover:bg-accent-soft/80"
                            title="Roll, name, sessional total (assignments + quizzes + presentation + attendance), mid term, grand total"
                        >Save &amp; print summary sheet</button>
                        <button
                            type="submit"
                            name="layout"
                            value="full"
                            formaction="{{ staff_route('marksheets.print') }}"
                            formtarget="_blank"
                            class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover"
                        >Save &amp; open printable sheet</button>
                    </div>
                </div>

                <p
                    x-show="loadStatus"
                    x-cloak
                    x-text="loadStatus"
                    class="mb-4 rounded-xl border px-4 py-3 text-sm"
                    :class="loadStatusType === 'success'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                        : (loadStatusType === 'warning'
                            ? 'border-amber-200 bg-amber-50 text-amber-950'
                            : 'border-red-200 bg-red-50 text-red-900')"
                ></p>

                @if ($prefillStatus ?? null)
                    <p @class([
                        'mb-4 rounded-xl border px-4 py-3 text-sm',
                        'border-emerald-200 bg-emerald-50 text-emerald-900' => ($prefillStatus['type'] ?? '') === 'success',
                        'border-amber-200 bg-amber-50 text-amber-950' => ($prefillStatus['type'] ?? '') === 'warning',
                        'border-red-200 bg-red-50 text-red-900' => ($prefillStatus['type'] ?? '') === 'error',
                    ])>{{ $prefillStatus['message'] }}</p>
                @endif

                <div class="lms-bordered-table-wrap">
                    <table class="lms-bordered-table lms-bordered-table--flush-top min-w-[56rem] text-xs">
                        <thead>
                            <tr>
                                <th class="whitespace-nowrap">Roll</th>
                                <th class="min-w-[8rem]">Student</th>
                                @foreach ($sessionalComponents as $component)
                                    <th class="w-12 px-1 text-center whitespace-nowrap" title="{{ $component['label'] }} (max {{ rtrim(rtrim(number_format($component['weight'], 1), '0'), '.') }})">{{ $component['short_label'] }}</th>
                                @endforeach
                                <th class="w-12 px-1 text-center whitespace-nowrap" title="Total of sessional components (max 10)">Total</th>
                                <th class="w-20 px-1 text-center whitespace-nowrap" title="{{ $midTermComponent['label'] }} (max {{ rtrim(rtrim(number_format($midTermComponent['weight'], 1), '0'), '.') }}). Mark A if the student did not sit Mid Term.">{{ $midTermComponent['short_label'] }}</th>
                                <th class="w-12 px-1 text-center whitespace-nowrap" title="Sessional grand total (max 30)">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $studentRow)
                                <tr
                                    :class="{
                                        'marksheet-row-absent': isMidTermAbsent({{ $studentRow['student_id'] }}),
                                        'marksheet-row-active': isActiveRow({{ $studentRow['student_id'] }}) && ! isMidTermAbsent({{ $studentRow['student_id'] }}),
                                    }"
                                >
                                    <td class="font-mono tabular-nums whitespace-nowrap">{{ $studentRow['roll'] }}</td>
                                    <td class="max-w-[12rem] font-medium text-ink" title="{{ $studentRow['name'] }}">
                                        <span class="block truncate">{{ $studentRow['name'] }}</span>
                                        @if (! empty($studentRow['is_previous']))
                                            <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted">Transferred</span>
                                        @endif
                                    </td>
                                    @foreach ($sessionalComponents as $component)
                                        @if ($component['key'] === 'attendance')
                                            <td class="px-1 text-center font-mono tabular-nums text-ink-muted">
                                                <span x-text="attendanceCell({{ $studentRow['student_id'] }})"></span>
                                            </td>
                                        @else
                                            <td
                                                class="px-1 text-center"
                                                :class="isActiveCell({{ $studentRow['student_id'] }}, '{{ $component['key'] }}') ? 'marksheet-cell-focus' : ''"
                                            >
                                                <input
                                                    type="number"
                                                    name="marks[{{ $studentRow['student_id'] }}][{{ $component['key'] }}]"
                                                    value="{{ $savedMarks[$studentRow['student_id']][$component['key']] ?? '' }}"
                                                    min="0"
                                                    :max="maxWeightFor('{{ $component['key'] }}')"
                                                    step="0.01"
                                                    class="mx-auto w-11 max-w-[2.75rem] rounded border border-border bg-surface px-0.5 py-0.5 text-center text-[11px] font-mono tabular-nums focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/40"
                                                    :title="'{{ $component['short_label'] }} max ' + maxWeightFor('{{ $component['key'] }}')"
                                                    @focus="setActiveCell({{ $studentRow['student_id'] }}, '{{ $component['key'] }}')"
                                                    @keydown.down.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, '{{ $component['key'] }}', 'down')"
                                                    @keydown.up.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, '{{ $component['key'] }}', 'up')"
                                                    @keydown.enter.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, '{{ $component['key'] }}', 'down')"
                                                    @keydown.left.prevent="navigateMarkRow({{ $studentRow['student_id'] }}, '{{ $component['key'] }}', 'left')"
                                                    @keydown.right.prevent="navigateMarkRow({{ $studentRow['student_id'] }}, '{{ $component['key'] }}', 'right')"
                                                    @input="onMarkInput('{{ $studentRow['student_id'] }}', '{{ $component['key'] }}', $event)"
                                                >
                                            </td>
                                        @endif
                                    @endforeach
                                    <td class="px-1 text-center font-mono font-semibold tabular-nums text-ink" x-text="sessionalSubtotalCell({{ $studentRow['student_id'] }})"></td>
                                    <td
                                        class="px-1 text-center"
                                        :class="isActiveCell({{ $studentRow['student_id'] }}, 'mid_term') ? 'marksheet-cell-focus' : ''"
                                    >
                                        <div class="mx-auto flex w-[4.5rem] items-center justify-center">
                                            <input type="hidden" name="marks[{{ $studentRow['student_id'] }}][mid_term_absent]" :value="isMidTermAbsent({{ $studentRow['student_id'] }}) ? '1' : '0'">
                                            <input
                                                type="text"
                                                inputmode="decimal"
                                                name="marks[{{ $studentRow['student_id'] }}][mid_term]"
                                                value="{{ ($savedMarks[$studentRow['student_id']]['mid_term_absent'] ?? false) ? 'A' : ($savedMarks[$studentRow['student_id']]['mid_term'] ?? '') }}"
                                                class="w-11 max-w-[2.75rem] rounded border border-border bg-surface px-0.5 py-0.5 text-center text-[11px] font-mono tabular-nums uppercase focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/40"
                                                :class="isMidTermAbsent({{ $studentRow['student_id'] }})
                                                    ? 'border-red-300 bg-red-100 font-bold text-red-800'
                                                    : ''"
                                                title="Mid Term max 20 — type A for absent"
                                                @focus="setActiveCell({{ $studentRow['student_id'] }}, 'mid_term')"
                                                @blur="onMidTermBlur({{ $studentRow['student_id'] }}, $event)"
                                                @keydown.down.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, 'mid_term', 'down')"
                                                @keydown.up.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, 'mid_term', 'up')"
                                                @keydown.enter.prevent="navigateMarkColumn({{ $studentRow['student_id'] }}, 'mid_term', 'down')"
                                                @keydown.left.prevent="navigateMarkRow({{ $studentRow['student_id'] }}, 'mid_term', 'left')"
                                                @keydown.right.prevent="navigateMarkRow({{ $studentRow['student_id'] }}, 'mid_term', 'right')"
                                                @input="onMarkInput('{{ $studentRow['student_id'] }}', 'mid_term', $event)"
                                            >
                                        </div>
                                    </td>
                                    <td class="px-1 text-center font-mono font-semibold tabular-nums text-ink" x-text="totalCell({{ $studentRow['student_id'] }})"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @elseif ($batchId && $subjectId)
            <p class="border-t border-border pt-5 text-sm text-ink-muted">No active students in this class section.</p>
        @endif
    </x-lms.data-shell>
@endsection
