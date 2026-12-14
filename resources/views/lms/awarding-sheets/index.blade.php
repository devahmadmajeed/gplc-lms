@extends('layouts.app')
@section('title', 'Awarding sheet — '.config('app.name'))
@section('heading', 'Awarding sheet')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Print Mid Term awarding sheet">
        <p class="mb-4 text-sm text-ink-muted">
            Select a class section and subject to print a Mid Term awarding sheet with Sr No., Roll No., Name, and blank Obtained marks columns for writing.
        </p>

        <form
            method="get"
            action="{{ staff_route('awarding-sheets.print') }}"
            target="_blank"
            class="grid gap-4"
            x-data="{
                batchId: @js((string) ($batchId ?? '')),
                subjectId: @js((string) ($subjectId ?? '')),
                subjectsByBatch: @js($subjectsByBatch),
                subjects() {
                    return this.subjectsByBatch[String(this.batchId)] ?? [];
                },
                onBatchChange() {
                    this.subjectId = '';
                },
            }"
        >
            <div class="grid gap-4 md:grid-cols-2 max-w-3xl">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                    <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" x-model="batchId" @change="onBatchChange()" required>
                        <option value="">— Select —</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}">{{ $b->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Subject</span>
                    <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" x-model="subjectId" required>
                        <option value="">— Select subject —</option>
                        <template x-for="subject in subjects()" :key="subject.id">
                            <option :value="String(subject.id)" x-text="subject.name"></option>
                        </template>
                    </select>
                </label>
            </div>

            <button type="submit" class="w-fit rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">
                Print awarding sheet
            </button>
        </form>
    </x-lms.data-shell>
@endsection
