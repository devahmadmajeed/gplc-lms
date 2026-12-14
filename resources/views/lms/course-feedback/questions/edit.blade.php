@extends('layouts.app')
@section('title', 'Edit feedback question — '.config('app.name'))
@section('heading', 'Edit question')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6">
        <a href="{{ route('course-feedback.questions.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Questions</a>
    </div>
    <x-lms.data-shell title="Edit question">
        <form method="post" action="{{ route('course-feedback.questions.update', $question) }}" class="mx-auto max-w-2xl space-y-5">
            @csrf
            @method('PUT')
            @include('lms.course-feedback.questions.partials.fields', ['question' => $question])
            <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Update question</button>
        </form>
    </x-lms.data-shell>
@endsection
