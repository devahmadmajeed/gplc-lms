@extends('layouts.app')
@section('title', 'Teacher portal — '.config('app.name'))
@section('heading', 'Dashboard')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.teacher.partials.dashboard-detail-card', [
        'teacher' => auth()->user(),
        'teachingAssignmentCount' => $teachingAssignmentCount,
    ])

    @include('lms.partials.announcements-marquee', [
        'portalAnnouncements' => $portalAnnouncements,
        'slow' => true,
    ])

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('teacher.attendance.index') }}" class="group relative overflow-hidden rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-rose-400 hover:shadow-float">
            <x-icons name="check-circle" class="h-8 w-8 text-rose-500 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Attendance</p>
        </a>
        <a href="{{ route('teacher.assignments.index') }}" class="group relative overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-float">
            <x-icons name="clipboard" class="h-8 w-8 text-amber-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Assignments</p>
        </a>
        <a href="{{ route('teacher.online-classes.index') }}" class="group relative overflow-hidden rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-indigo-400 hover:shadow-float">
            <x-icons name="link" class="h-8 w-8 text-indigo-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Online classes</p>
        </a>
        <a href="{{ route('teacher.quizzes.index') }}" class="group relative overflow-hidden rounded-2xl border border-violet-200 bg-gradient-to-br from-violet-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-violet-400 hover:shadow-float">
            <x-icons name="document-text" class="h-8 w-8 text-violet-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Quizzes</p>
        </a>
        <a href="{{ route('teacher.course-outlines.index') }}" class="group relative overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-float">
            <x-icons name="book-open" class="h-8 w-8 text-emerald-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Course outlines</p>
        </a>
        <a href="{{ route('teacher.important-materials.index') }}" class="group relative overflow-hidden rounded-2xl border border-fuchsia-200 bg-gradient-to-br from-fuchsia-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-fuchsia-400 hover:shadow-float">
            <x-icons name="academic-cap" class="h-8 w-8 text-fuchsia-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Important Study Material</p>
        </a>
        <a href="{{ route('teacher.timetable') }}" class="group relative overflow-hidden rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-sky-400 hover:shadow-float">
            <x-icons name="calendar" class="h-8 w-8 text-sky-600 transition group-hover:scale-110" />
            <p class="mt-4 text-base font-semibold text-ink">Timetable</p>
        </a>
    </div>
@endsection
