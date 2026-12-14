@extends('layouts.app')
@section('title', 'Attendance — '.config('app.name'))
@section('heading', 'Mark attendance')
@section('container_class', 'max-w-[96rem]')
@section('content')
    @include('lms.partials.flash-alerts')
    @error('attendance')
        <div class="mb-4 rounded-xl border border-red-200/80 bg-red-50 px-4 py-3 text-sm text-red-900">{{ $message }}</div>
    @enderror
    @error('shift')
        <div class="mb-4 rounded-xl border border-red-200/80 bg-red-50 px-4 py-3 text-sm text-red-900">{{ $message }}</div>
    @enderror
    @error('target_subject_id')
        <div class="mb-4 rounded-xl border border-red-200/80 bg-red-50 px-4 py-3 text-sm text-red-900">{{ $message }}</div>
    @enderror
    <div class="space-y-8">
        <div class="lms-teacher-page-card rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5">
            @if ($batches->isEmpty())
                <p class="text-sm text-ink-muted">No active class sections are available{{ $isTeacher ? ' for your teaching assignments' : '' }}.</p>
            @else
            <form method="get" action="{{ staff_route('attendance.index') }}" class="grid gap-3 md:grid-cols-5">
                <label class="block md:col-span-2"><span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Class section</span>
                    <select name="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        <option value="">— Select class section —</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}" @selected($batchId !== null && (int) $batchId === (int) $b->id)>{{ $b->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Session date</span>
                    <input type="date" name="session_on" value="{{ $sessionOn }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Subject {{ $isTeacher ? '' : '(optional)' }}</span>
                    <select name="subject_id" id="attendance-subject-id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        <option value="">— Select class section first —</option>
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Class session</span>
                    <select name="session_number" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        @foreach ($sessionNumberOptions as $number => $label)
                            <option value="{{ $number }}" @selected((int) ($sessionNumber ?? 1) === (int) $number)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="md:col-span-5 flex flex-wrap gap-2">
                    <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover">Load class</button>
                    <a href="{{ staff_route('attendance.report') }}" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-accent">Attendance report</a>
                    @if (auth()->user()?->role === 'admin')
                        <a href="{{ route('attendance.sheets') }}" class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-800 hover:bg-indigo-100">Print monthly sheets</a>
                    @endif
                </div>
            </form>
            @unless ($classLoaded)
            @endunless
            <script>
                (() => {
                    const subjectsByBatch = @json($subjectsByBatch);
                    const isTeacher = @json($isTeacher);
                    const initialBatchId = @json($batchId);
                    const initialSubjectId = @json($subjectId);
                    const batchSelect = document.querySelector('select[name="batch_id"]');
                    const subjectSelect = document.getElementById('attendance-subject-id');
                    if (!batchSelect || !subjectSelect) {
                        return;
                    }

                    const refillSubjects = (preserveSelection = false) => {
                        const batchId = batchSelect.value;
                        const list = subjectsByBatch[batchId] ?? subjectsByBatch[String(batchId)] ?? [];
                        let html = '';

                        if (!batchId) {
                            html = '<option value="">— Select class section first —</option>';
                        } else if (!isTeacher) {
                            html = '<option value="">— Whole class —</option>';
                            list.forEach((subject) => {
                                html += `<option value="${subject.id}">${subject.name}</option>`;
                            });
                        } else if (list.length === 0) {
                            html = '<option value="">— No subjects assigned to you —</option>';
                        } else {
                            html = '<option value="">— Select subject —</option>';
                            list.forEach((subject) => {
                                html += `<option value="${subject.id}">${subject.name}</option>`;
                            });
                        }

                        subjectSelect.innerHTML = html;

                        if (preserveSelection && initialSubjectId && String(batchId) === String(initialBatchId)) {
                            subjectSelect.value = String(initialSubjectId);
                        }
                    };

                    batchSelect.addEventListener('change', () => refillSubjects(false));
                    refillSubjects(true);
                })();
            </script>
            @endif
        </div>

        @if ($classLoaded && $batch && $subjectId && $sessionSourceForShift && $sessionSourceForShift->entries->isNotEmpty() && $siblingSubjectsForShift->isNotEmpty())
            <div class="lms-teacher-page-card rounded-2xl border border-accent/25 bg-accent-soft/25 p-4 shadow-card sm:p-5">
                <form method="post" action="{{ staff_route('attendance.shift-subject') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="source_session_id" value="{{ $sessionSourceForShift->id }}">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-ink">Copy marks to another subject — same section only</p>
                    </div>
                    <label class="block shrink-0">
                        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Target subject</span>
                        <select name="target_subject_id" required class="min-w-[12rem] rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                            @foreach ($siblingSubjectsForShift as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Copy attendance</button>
                </form>
            </div>
        @endif

        @if ($classLoaded && $batch && $students->isNotEmpty())
            @if ($attendanceAlreadyMarked ?? false)
                @php
                    $markedSubject = $subjectId ? $subjects->firstWhere('id', $subjectId) : null;
                @endphp
                <div class="mb-4 rounded-xl border border-amber-200/80 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    Attendance for {{ $markedSubject?->name ?? 'this class section' }} is already marked on {{ \Carbon\Carbon::parse($sessionOn)->displayDate() }} ({{ $sessionNumberOptions[$sessionNumber] ?? 'this session' }}). You can review or update it below — the system does not allow a second entry for the same section, subject, day, and class session.
                </div>
            @endif
            <form id="attendance-marking-form" method="post" action="{{ $editingSession ? staff_route('attendance.update', $editingSession) : staff_route('attendance.store') }}" class="rounded-2xl border border-border bg-surface shadow-card overflow-hidden">
                @csrf
                @if ($editingSession)
                    @method('PUT')
                @endif
                <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                @if ($subjectId)
                    <input type="hidden" name="subject_id" value="{{ $subjectId }}">
                @elseif ($isTeacher && $subjects->isNotEmpty())
                    <div class="border-b border-amber-200/80 bg-amber-50/50 px-4 py-3 sm:px-5">
                        <label class="flex flex-wrap items-center gap-3 text-sm">
                            <span class="font-semibold text-amber-950">Subject (required to save)</span>
                            <select name="subject_id" required class="min-w-[14rem] rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                <option value="">— Select subject —</option>
                                @foreach ($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                @endif
                @unless ($editingSession)
                    <input type="hidden" name="session_on" value="{{ $sessionOn }}">
                    <input type="hidden" name="session_number" value="{{ $sessionNumber }}">
                @endunless
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3 sm:px-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <p class="text-sm font-semibold text-ink">{{ $editingSession ? 'Edit attendance' : 'Roster' }} · {{ $batch->displayLabel() }}</p>
                        @if ($editingSession)
                            <label class="inline-flex items-center gap-2 text-sm">
                                <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Session date</span>
                                <input type="date" name="session_on" value="{{ old('session_on', $sessionOn) }}" required class="rounded-xl border border-border px-3 py-2 text-sm">
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm">
                                <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Class session</span>
                                <select name="session_number" required class="rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                    @foreach ($sessionNumberOptions as $number => $label)
                                        <option value="{{ $number }}" @selected((int) old('session_number', $sessionNumber) === (int) $number)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @else
                            <span class="text-sm text-ink-muted">· {{ \Carbon\Carbon::parse($sessionOn)->displayDate() }} · {{ $sessionNumberOptions[$sessionNumber] ?? '1st class' }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($editingSession)
                            <a href="{{ staff_route('attendance.index', ['batch_id' => $batch->id, 'session_on' => $sessionOn, 'subject_id' => $subjectId, 'session_number' => $sessionNumber]) }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Cancel edit</a>
                        @endif
                        <button type="submit" class="rounded-xl bg-accent px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-600">{{ $editingSession ? 'Update attendance' : 'Save attendance' }}</button>
                    </div>
                </div>
                <div class="border-b border-border bg-surface-muted/40 px-4 py-2.5 sm:px-5">
                    <div class="flex flex-wrap items-center gap-4 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <span>Apply to all:</span>
                        @foreach ($statusLabels as $code => $label)
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-2.5 py-1">
                                <input type="radio" name="bulk_status" value="{{ $code }}" class="h-3.5 w-3.5 border-border text-accent focus:ring-accent/30" @checked($code === 'P')>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[880px] text-sm">
                        <thead class="bg-surface-muted/70 text-xs uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th class="px-4 py-3 text-left">Roll no</th>
                                <th class="px-4 py-3 text-left">Student name</th>
                                @foreach ($statusLabels as $code => $label)
                                    <th class="px-4 py-3 text-center">{{ $code }} <span class="normal-case font-normal">{{ $label }}</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($students as $student)
                                <tr class="hover:bg-surface-muted/40">
                                    <td class="px-4 py-3 text-ink-muted">{{ $rollNos[$student->id] ?? '—' }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $student->full_name }}</td>
                                    @foreach ($statusLabels as $code => $label)
                                        <td class="px-4 py-3 text-center">
                                            <label class="inline-flex cursor-pointer items-center justify-center">
                                                <input type="radio" name="status[{{ $student->id }}]" value="{{ $code }}" data-student-status class="h-4 w-4 border-border text-accent focus:ring-accent/30" @checked(($sessionStatuses[$student->id] ?? 'P') === $code)>
                                            </label>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
            <script>
                (() => {
                    const form = document.getElementById('attendance-marking-form');
                    if (!form) return;
                    const bulkRadios = form.querySelectorAll('input[name="bulk_status"]');
                    const studentRadios = form.querySelectorAll('input[data-student-status]');

                    bulkRadios.forEach((bulk) => {
                        bulk.addEventListener('change', () => {
                            if (!bulk.checked) return;
                            studentRadios.forEach((radio) => {
                                if (radio.value === bulk.value) {
                                    radio.checked = true;
                                }
                            });
                        });
                    });
                })();
            </script>
        @elseif ($classLoaded && $batch)
            <div class="rounded-2xl border border-border bg-surface p-6 text-sm text-ink-muted shadow-card">
                @if (! $batch->semesterHasStarted($sessionOn))
                    Attendance is not available yet. This class section’s semester starts on
                    {{ optional($batch->semester_starts_on)->format('d M Y') ?? '—' }}.
                    Enrolled students will appear here once the semester begins.
                @else
                    No active students found in this class section.
                @endif
            </div>
        @endif

    </div>
@endsection
