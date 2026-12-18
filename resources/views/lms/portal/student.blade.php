@extends('layouts.app')
@section('title', 'Student portal � '.config('app.name'))
@section('heading', 'Student portal')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet. Contact admin to complete your profile and class assignment.</p>
        </x-lms.data-shell>
    @else
        <div class="space-y-8">
            <x-lms.data-shell :title="'My class · '.$batch->displayLabel()">
                <div class="flex flex-wrap items-center gap-3 text-sm text-ink-muted">
                    <span>Academic year: <strong class="text-ink">{{ $batch->academicYear->title ?? '�' }}</strong></span>
                    <span>Roll no: <strong class="text-ink">{{ \App\Support\StudentRoll::display($student->currentEnrollment->roll_no ?? '') }}</strong></span>
                    <a href="{{ route('student.timetable') }}" class="font-semibold text-accent">View timetable</a>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Course outline">
                @forelse ($outlines as $outline)
                    <div class="mb-6 rounded-xl border border-border p-4 last:mb-0">
                        <div class="mb-3">
                            <h3 class="text-sm font-semibold text-ink">
                                {{ $outline->subject->name }}
                                @if ($outline->teacher?->name)
                                    <span class="font-normal text-ink-muted">· {{ $outline->teacher->name }}</span>
                                @endif
                            </h3>
                            <p class="text-xs text-ink-muted">{{ $outline->book_title ?: 'No primary book set' }}</p>
                        </div>
                        @if ($outline->topics->isEmpty())
                            <p class="text-sm text-ink-muted">No topics shared yet.</p>
                        @else
                            <div class="space-y-4">
                                @foreach ($outline->topics as $topic)
                                    <div class="rounded-lg border border-border/70 p-3">
                                        <p class="text-sm font-semibold text-ink">{{ $topic->title }}</p>
                                        <ul class="mt-2 space-y-2 text-sm">
                                            @foreach ($topic->modules as $module)
                                                @php
                                                    $unlocked = filled($module->pdf_path) || filled($module->pptx_path) || filled($module->video_url);
                                                @endphp
                                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border/60 px-3 py-2">
                                                    <span class="font-medium {{ $unlocked ? 'text-ink' : 'text-ink-muted' }}">{{ $module->title }}</span>
                                                    @if ($unlocked)
                                                        <span class="flex flex-wrap items-center gap-2 text-xs">
                                                            @if ($module->pdf_path)
                                                                <a href="{{ \App\Support\StoredPublicPath::url($module->pdf_path) }}" target="_blank" class="font-semibold text-accent">PDF</a>
                                                            @endif
                                                            @if ($module->pptx_path)
                                                                <a href="{{ \App\Support\StoredPublicPath::url($module->pptx_path) }}" target="_blank" class="font-semibold text-accent">PPTX</a>
                                                            @endif
                                                            @if ($module->video_url)
                                                                <a href="{{ $module->video_url }}" target="_blank" class="font-semibold text-accent">Video</a>
                                                            @endif
                                                        </span>
                                                    @else
                                                        <span class="rounded-full bg-surface-muted px-2 py-0.5 text-xs font-semibold text-ink-muted">Locked</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">No course outline published for your class yet.</p>
                @endforelse
            </x-lms.data-shell>

            <x-lms.data-shell title="Attendance">
                @if ($attendanceByDate->isEmpty())
                    <p class="text-sm text-ink-muted">No attendance entries yet.</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-emerald-600">{{ number_format((float) ($attendancePercentage ?? 0), 0) }}%</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead class="text-xs uppercase tracking-wider text-ink-muted">
                                <tr>
                                    @foreach ($attendanceByDate as $date => $status)
                                        <th class="border-b border-border px-2 py-2 text-center">{{ $date }}</th>
                                    @endforeach
                                    <th class="border-b border-border px-2 py-2 text-center">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach ($attendanceByDate as $status)
                                        <td class="border-b border-border/70 px-2 py-2 text-center font-semibold">{{ $status }}</td>
                                    @endforeach
                                    <td class="border-b border-border/70 px-2 py-2 text-center font-semibold text-accent">{{ number_format((float) ($attendancePercentage ?? 0), 0) }}%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-lms.data-shell>
        </div>
    @endif
@endsection
