@extends('layouts.app')
@section('title', 'Student dashboard - '.config('app.name'))
@section('heading', 'Dashboard')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet. Contact admin to complete your profile and class assignment.</p>
        </x-lms.data-shell>
    @else
        @include('lms.portal.partials.student-dashboard-hero', [
            'student' => $student,
            'batch' => $batch,
            'attendancePercentage' => $attendancePercentage,
        ])

        <div class="grid gap-6 lg:grid-cols-2 lg:items-stretch">
            @include('lms.portal.partials.student-announcements-panel', ['portalAnnouncements' => $portalAnnouncements])

            <section id="student-tutorial-videos" class="scroll-mt-24 flex flex-col overflow-hidden rounded-2xl border border-violet-200/90 bg-gradient-to-b from-violet-50/90 to-surface shadow-card">
                <div class="flex shrink-0 items-center gap-3 border-b border-violet-200/80 bg-violet-100/50 px-5 py-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-600 text-white shadow-md">
                        <x-icons name="presentation" class="h-5 w-5 shrink-0 text-white" />
                    </span>
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-violet-900">Video tutorials</h2>
                        <p class="text-xs text-violet-800/80">Featured video and institute guides</p>
                    </div>
                </div>
                @include('lms.portal.partials.student-dashboard-videos')
            </section>
        </div>
    @endif
@endsection