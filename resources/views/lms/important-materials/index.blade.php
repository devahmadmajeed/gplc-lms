@extends('layouts.app')
@section('title', 'Important Study Material — '.config('app.name'))
@section('heading', 'Important Study Material')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.important-materials.partials.toggle-styles')
    @include('lms.partials.flash-alerts')

    @if ($batches->isEmpty())
        <x-lms.data-shell title="No class sections">
        </x-lms.data-shell>
    @else
        <form method="get" action="{{ staff_route('important-materials.index') }}" class="mb-6 rounded-2xl border border-border bg-surface p-4 shadow-card">
            <label class="block max-w-md">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                <select
                    name="batch_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
                    <option value="" @selected($selectedBatch === null)>Select the Class</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected($selectedBatch !== null && (int) $selectedBatch->id === (int) $batch->id)>
                            {{ $batch->displayLabel() }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>

        @if ($selectedBatch)
            @if ($semesterShareHint)
                <p class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50/70 px-4 py-3 text-sm leading-relaxed text-indigo-950">
                    {{ $semesterShareHint }}
                </p>
            @endif
            @if ($subjectCards->isEmpty())
                <x-lms.data-shell title="No subjects">
                    <p class="text-sm text-ink-muted">No subjects are assigned to this class section.</p>
                </x-lms.data-shell>
            @else
                <div class="space-y-3">
                    @foreach ($subjectCards as $card)
                        @include('lms.important-materials.partials.subject-toggle', [
                            'batch' => $card->batch,
                            'subject' => $card->subject,
                            'hub' => $card->hub,
                            'sharedSectionNames' => $card->sharedSectionNames ?? collect(),
                            'readOnly' => false,
                            'open' => $loop->first,
                        ])
                    @endforeach
                </div>
            @endif
        @else
            <x-lms.data-shell title="Select the Class">
            </x-lms.data-shell>
        @endif
    @endif
@endsection
