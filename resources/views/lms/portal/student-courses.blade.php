@extends('layouts.app')
@section('title', 'Courses — '.config('app.name'))
@section('heading', 'Courses')
@section('container_class', 'max-w-[95rem]')
@section('content')
    <style>
        .student-course-toggle summary::-webkit-details-marker {
            display: none;
        }
        .student-course-toggle > summary {
            list-style: none;
        }
        .student-course-chevron {
            transition: transform 0.18s ease;
        }
        .student-course-toggle[open] > summary .student-course-chevron {
            transform: rotate(90deg);
        }
    </style>

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @elseif ($subjects->isEmpty())
        <x-lms.data-shell title="Courses">
            <p class="text-sm text-ink-muted">No subjects enrolled yet.</p>
        </x-lms.data-shell>
    @else
        @php
            $outlinesBySubject = $outlines->groupBy(fn ($outline) => (int) $outline->subject_id);
        @endphp
        <div class="space-y-3">
            @foreach ($subjects as $row)
                @include('lms.portal.partials.student-course-outline-toggle', [
                    'row' => $row,
                    'outlines' => $outlinesBySubject->get((int) $row->id, collect()),
                    'dueBySubject' => $dueBySubject,
                    'loop' => $loop,
                ])
            @endforeach
        </div>
    @endif
@endsection
