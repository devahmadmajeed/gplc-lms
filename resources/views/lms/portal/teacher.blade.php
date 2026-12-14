@extends('layouts.app')
@section('title', 'Teacher portal — '.config('app.name'))
@section('heading', 'Teacher portal')
@section('content')
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['My classes', 'Attendance', 'Assignments', 'Gradebook'] as $t)
            <div class="rounded-2xl border border-border bg-surface p-5 text-center shadow-card">
                <p class="text-sm font-semibold text-ink">{{ $t }}</p>
            </div>
        @endforeach
    </div>
@endsection
