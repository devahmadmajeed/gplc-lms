@extends('layouts.app')
@section('title', $subject->name.' — Archive — '.config('app.name'))
@section('heading', $subject->name)
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-ink-muted">
        <a href="{{ route('student.archive') }}" class="font-semibold text-accent hover:text-accent-hover">Archive</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('student.archive.semester', $enrollment) }}" class="font-semibold text-accent hover:text-accent-hover">{{ $batch->displayLabel() }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-ink">{{ $subject->name }}</span>
        <span class="ml-2 rounded-md bg-surface-muted px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Read-only</span>
    </nav>

    @include('lms.partials.subject-work-brief', [
        'subjectBlock' => [
            'subject_name' => $subject->name,
            'subject_code' => $subject->code,
            'sessional' => $sessional,
            'assignments' => $assignments,
            'quizzes' => $quizzes,
            'materials' => $materials,
        ],
        'openSubject' => true,
    ])
@endsection
