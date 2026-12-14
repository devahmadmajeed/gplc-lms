@extends('layouts.app')
@section('title', 'Feedback — '.$subject->name.' — '.config('app.name'))
@section('heading', 'Feedback')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6">
        <a href="{{ route('student.feedback.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Courses</a>
    </div>

    <x-lms.data-shell title="{{ $subject->name }}">
        @if (filled($teacherName))
            <p class="mb-4 text-sm text-ink-muted">Teacher: {{ $teacherName }}</p>
        @endif

        <form method="post" action="{{ route('student.feedback.store', [$subject, $teacher]) }}" class="space-y-8">
            @csrf

            <div class="overflow-x-auto rounded-xl border border-border">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="border-b border-border bg-surface-muted/40 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th class="px-3 py-3">Question</th>
                            @foreach ($scale as $code => $label)
                                <th class="px-2 py-3 text-center">
                                    <span class="block text-ink">{{ $code }}</span>
                                    <span class="mt-0.5 block normal-case tracking-normal text-[10px] font-medium">{{ $label }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        @foreach ($questions as $question)
                            <tr>
                                <td class="px-3 py-3 font-medium text-ink">{{ $question->body }}</td>
                                @foreach ($scale as $code => $label)
                                    <td class="px-2 py-3 text-center">
                                        <input
                                            type="radio"
                                            name="answers[{{ $question->id }}]"
                                            value="{{ $code }}"
                                            required
                                            class="h-4 w-4 border-border text-accent focus:ring-accent/30"
                                            @checked(old('answers.'.$question->id) === $code)
                                            aria-label="{{ $label }}"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                Submit feedback
            </button>
        </form>
    </x-lms.data-shell>
@endsection
