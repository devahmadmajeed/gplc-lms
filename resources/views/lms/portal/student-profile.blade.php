@extends('layouts.app')
@section('title', 'My profile — '.config('app.name'))
@section('heading', 'My profile')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student)
        <x-lms.data-shell title="Profile Not Linked">
            <p class="text-sm text-ink-muted">No student record is linked to your login yet. Please contact the office so your admission can be connected to this account.</p>
        </x-lms.data-shell>
    @else
        @php
            $photoUrl = $student->picturePublicUrl();
            $roll = $enrollment ? \App\Support\StudentRoll::display($enrollment->roll_no ?? '') : '';
            $academic = $academicInfo ?? [];
            $academicRows = $batch && $enrollment ? [
                ['Session', $academic['session'] ?? '—'],
                ['Program', $academic['program'] ?? '—'],
                ['Date of joining', $academic['date_of_joining'] ?? '—'],
                ['Timing', $academic['timing'] ?? '—'],
                ['Current semester', $academic['current_semester'] ?? '—'],
                ['Years of education', $academic['years_of_education'] ?? '—'],
            ] : [];
            $personalRows = array_values(array_filter([
                ['Student name', $student->full_name],
                $student->father_name ? ['Father / guardian name', $student->father_name] : null,
                $student->gender ? ['Gender', ucfirst($student->gender)] : null,
                $student->date_of_birth ? ['Date of birth', $student->date_of_birth->displayDate()] : null,
                $student->cnic ? ['CNIC', \App\Support\PakistanCnic::display($student->cnic)] : null,
                ['Email', $student->email ?: ($user->email ?? '—')],
                $student->student_mobile ? ['Student mobile', \App\Support\StudentContactPhones::display($student->student_mobile)] : null,
                $student->admission_no ? ['Reference person', $student->admission_no] : null,
            ]));
            $profileTableHeadClass = 'bg-gradient-to-r from-[#7A1524] to-[#5C0A14] text-white';
            $profileFieldLabelClass = 'text-[#7A1524]';
            $profileTableClass = 'lms-student-profile-table';
            $profileTableHeadCellClass = 'px-4 py-3.5 text-left uppercase tracking-wider align-top';
            $profileTableBodyCellClass = 'px-4 py-3.5 text-ink align-top';
        @endphp

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('student.fee-ledger') }}" class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink shadow-sm transition hover:bg-surface-muted">Fee ledger</a>
                <a href="{{ route('student.courses') }}" class="rounded-xl bg-accent px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-accent-hover">My courses</a>
            </div>
        </div>

        {{-- Photo hero (maroon) --}}
        <div class="overflow-hidden rounded-3xl border border-[#5c0a14]/30 bg-gradient-to-br from-[#7A1524] to-[#5C0A14] shadow-card">
            <div class="px-5 py-8 sm:px-8 sm:py-10">
                <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-center sm:gap-8 sm:text-left">
                    <div class="shrink-0">
                        @if ($photoUrl)
                            <img
                                src="{{ $photoUrl }}"
                                alt=""
                                class="h-32 w-32 rounded-3xl border-4 border-white/90 bg-white object-cover shadow-float sm:h-36 sm:w-36"
                                width="144"
                                height="144"
                            >
                        @else
                            <div class="flex h-32 w-32 items-center justify-center rounded-3xl border-4 border-white/90 bg-white/10 text-3xl font-bold text-white shadow-float sm:h-36 sm:w-36" aria-hidden="true">
                                {{ mb_substr(trim($student->full_name), 0, 1) }}
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1 text-white">
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $student->full_name }}</h1>
                        @if ($batch && $enrollment)
                            <p class="mt-2 text-base font-medium text-white/90">{{ $batch->displayLabel() }}</p>
                            @if ($roll !== '')
                                <p class="mt-1 font-mono text-lg font-bold text-white">{{ $roll }}</p>
                            @endif
                        @elseif ($student->is_active ?? true)
                            <p class="mt-2 text-sm font-medium text-white/80">No active class enrollment right now.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[2fr_3fr]">
            {{-- 40% — Academic information --}}
            <x-lms.data-shell title="Academic Information" class="h-fit self-start">
                @if ($academicRows !== [])
                    <dl class="grid gap-x-4 gap-y-3 sm:grid-cols-2">
                        @foreach ($academicRows as [$label, $value])
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider {{ $profileFieldLabelClass }}">{{ $label }}</dt>
                                <dd @class([
                                    'mt-1 text-sm font-semibold text-ink break-words',
                                    'text-accent' => $label === 'Current semester',
                                ])>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="text-sm text-ink-muted">No current class enrollment is on file.</p>
                @endif
            </x-lms.data-shell>

            {{-- 60% — Personal, address, previous education --}}
            <div class="space-y-6">
                <x-lms.data-shell title="Personal Information">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        @foreach ($personalRows as [$label, $value])
                            <div class="rounded-xl border border-border/80 bg-surface-muted/20 px-4 py-3.5">
                                <dt class="text-[11px] font-bold uppercase tracking-wider {{ $profileFieldLabelClass }}">{{ $label }}</dt>
                                <dd @class([
                                    'mt-1.5 text-sm font-medium text-ink break-words',
                                    'font-mono' => in_array($label, ['CNIC', 'Student mobile'], true),
                                    'font-semibold' => $label === 'Student name',
                                ])>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-lms.data-shell>

                <x-lms.data-shell title="Address">
                    @if ($student->address)
                        <p class="whitespace-pre-wrap rounded-xl border border-border/80 bg-surface-muted/20 px-4 py-3.5 text-sm leading-relaxed text-ink">{{ $student->address }}</p>
                    @else
                        <p class="text-sm text-ink-muted">No address on file.</p>
                    @endif
                    @if ($student->reference_note)
                        <div class="mt-4 rounded-xl border border-border/80 bg-surface-muted/20 px-4 py-3.5">
                            <dt class="text-[11px] font-bold uppercase tracking-wider {{ $profileFieldLabelClass }}">Reference note</dt>
                            <dd class="mt-1.5 whitespace-pre-wrap text-sm text-ink">{{ $student->reference_note }}</dd>
                        </div>
                    @endif
                </x-lms.data-shell>

                <x-lms.data-shell title="Previous Academic Record">
                    @if ($student->previousEducations->isNotEmpty())
                        <div class="overflow-x-auto overflow-y-hidden rounded-2xl border border-border shadow-sm">
                            <table class="{{ $profileTableClass }} lms-stack-on-mobile min-w-[520px]">
                                <thead>
                                    <tr class="border-b border-[#5c0a14]/20 {{ $profileTableHeadClass }}">
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Degree</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Exam type</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Year</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Grade</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Roll</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Reg.</th>
                                        <th scope="col" class="{{ $profileTableHeadCellClass }}">Certificate</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border/80">
                                    @foreach ($student->previousEducations as $pe)
                                        <tr class="transition hover:bg-surface-muted/40">
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Degree">{{ $pe->degree ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Exam type">{{ $pe->examTypeLabel() ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }} tabular-nums" data-label="Year">{{ $pe->year ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Grade">{{ $pe->grade_or_marks ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Roll">{{ $pe->roll_no ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Reg.">{{ $pe->reg_no ?: '—' }}</td>
                                            <td class="{{ $profileTableBodyCellClass }}" data-label="Certificate">
                                                @if ($pe->certificatePublicUrl())
                                                    <a href="{{ $pe->certificatePublicUrl() }}" target="_blank" class="font-semibold text-accent hover:text-accent-hover">View</a>
                                                @else
                                                    <span class="text-ink-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-sm text-ink-muted">No previous education records on file.</p>
                    @endif
                </x-lms.data-shell>
            </div>
        </div>

        <div class="mt-6 rounded-2xl border border-dashed border-border bg-surface-muted/20 p-5 text-sm text-ink-muted">
            <p class="font-semibold text-ink">Need a correction?</p>
            <p class="mt-2">Profile changes are made by the office. Reach out to your institute if any detail is wrong.</p>
        </div>
    @endif
@endsection
