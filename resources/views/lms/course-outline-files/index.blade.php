@extends('layouts.app')
@section('title', 'Course outlines — '.config('app.name'))
@section('heading', 'Course outlines')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if ($batches->isEmpty())
        <x-lms.data-shell title="No class sections">
            <p class="text-sm text-ink-muted">Create batches under Academic setup first.</p>
        </x-lms.data-shell>
    @else
        <form method="get" action="{{ route('course-outline-files.index') }}" class="mb-6 rounded-2xl border border-border bg-surface p-4 shadow-card">
            <label class="block max-w-md">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                <select
                    name="batch_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
                    <option value="" @selected($selectedBatch === null)>Select the class</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected($selectedBatch !== null && (int) $selectedBatch->id === (int) $batch->id)>
                            {{ $batch->displayLabel() }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>

        @if ($selectedBatch)
            @if ($subjectCards->isEmpty())
                <x-lms.data-shell title="No subjects">
                    <p class="text-sm text-ink-muted">No subjects are assigned to this class section.</p>
                </x-lms.data-shell>
            @else
                <div class="space-y-3">
                    @foreach ($subjectCards as $card)
                        @include('lms.course-outline-files.partials.subject-toggle', [
                            'batch' => $card->batch,
                            'subject' => $card->subject,
                            'outline' => $card->outline,
                            'open' => $loop->first,
                        ])
                    @endforeach
                </div>
            @endif
        @else
            <x-lms.data-shell title="Select the class">
                <p class="text-sm text-ink-muted">Choose a class section to manage course outline files by subject.</p>
            </x-lms.data-shell>
        @endif
    @endif
@endsection
