@extends('layouts.app')
@section('title', 'Add feedback questions — '.config('app.name'))
@section('heading', 'Add questions')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6">
        <a href="{{ route('course-feedback.questions.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Questions</a>
    </div>

    <x-lms.data-shell title="New questions">
        <p class="mb-4 text-sm text-ink-muted">All questions are available to students once feedback is assigned to their semester.</p>
        <form
            method="post"
            action="{{ route('course-feedback.questions.store') }}"
            class="mx-auto max-w-2xl space-y-4"
            x-data="{
                rows: @js(old('questions', [['body' => '']]) ?: [['body' => '']]),
                add() { this.rows.push({ body: '' }); },
                remove(i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
            }"
        >
            @csrf

            <template x-for="(row, index) in rows" :key="index">
                <div class="rounded-xl border border-border bg-surface-muted/20 p-4">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted" x-text="'Question ' + (index + 1)"></span>
                        <button
                            type="button"
                            class="text-xs font-semibold text-red-600 hover:text-red-700 disabled:opacity-40"
                            @click="remove(index)"
                            :disabled="rows.length === 1"
                        >Remove</button>
                    </div>
                    <textarea
                        :name="'questions[' + index + '][body]'"
                        rows="3"
                        required
                        maxlength="1000"
                        x-model="row.body"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="e.g. The teacher explains concepts clearly."
                    ></textarea>
                </div>
            </template>

            @error('questions')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
            @error('questions.0.body')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button
                    type="button"
                    @click="add()"
                    class="inline-flex items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted"
                >
                    <x-icons name="plus" class="h-4 w-4" />
                    Add another
                </button>
                <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">
                    Save questions
                </button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
