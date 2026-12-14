@extends('layouts.app')
@section('title', 'Feedback questions — '.config('app.name'))
@section('heading', 'Feedback')
@section('content')
    @include('lms.partials.flash-alerts')
    @if (session('error'))
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
    @endif
    @include('lms.partials.toolbar', [
        'title' => 'Feedback questions',
        'primaryHref' => route('course-feedback.questions.create'),
        'primaryLabel' => 'Add questions',
    ])

    <div class="mb-4 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('course-feedback.assignments.index') }}" class="font-semibold text-accent hover:text-accent-hover">Assign to semester</a>
    </div>

    <x-lms.data-shell title="Question bank">
        <p class="mb-4 text-sm text-ink-muted">Shared questions for every course. Scale: A Strongly Agree → E Strongly Disagree.</p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[480px] text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Question</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($questions as $question)
                        <tr>
                            <td class="py-3 pr-4 font-medium text-ink">{{ $question->body }}</td>
                            <td class="py-3 text-right">
                                <a href="{{ route('course-feedback.questions.edit', $question) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                                <form method="post" action="{{ route('course-feedback.questions.destroy', $question) }}" class="ms-3 inline" onsubmit="return confirm('Delete this question?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-8 text-center text-ink-muted">No questions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
