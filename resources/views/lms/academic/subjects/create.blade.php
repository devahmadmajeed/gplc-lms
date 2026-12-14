@extends('layouts.app')
@section('title', 'Add subjects — '.config('app.name'))
@section('heading', 'New subjects')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('academic.subjects.index') }}" class="text-sm font-semibold text-accent">← Subjects</a></div>

    @php
        $emptyRow = ['name' => '', 'code' => '', 'sort_order' => 0, 'academic_level_id' => ''];
        $oldRows = old('subjects');
        $initialRows = is_array($oldRows) && $oldRows !== []
            ? collect($oldRows)->values()->map(fn ($row) => array_merge($emptyRow, is_array($row) ? $row : []))->all()
            : [$emptyRow];
        $levelOptions = $levels->map(fn ($l) => ['id' => (string) $l->id, 'name' => $l->name])->values()->all();
    @endphp

    <x-lms.data-shell title="Subjects">
        <p class="mb-4 text-sm text-ink-muted">Add one or more subjects and choose the semester / level each belongs to.</p>

        @if ($levels->isEmpty())
            <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                No academic levels yet.
                <a href="{{ route('academic.levels.create') }}" class="font-semibold text-accent underline">Create a level</a>
                first so you can assign subjects to a semester.
            </p>
        @endif

        <form
            method="post"
            action="{{ route('academic.subjects.store') }}"
            class="space-y-4"
            x-data="{
                rows: @js($initialRows),
                levels: @js($levelOptions),
                add() { this.rows.push({ name: '', code: '', sort_order: 0, academic_level_id: '' }); },
                remove(i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
            }"
        >
            @csrf

            <template x-for="(row, index) in rows" :key="index">
                <div class="rounded-xl border border-border bg-surface-muted/20 p-4">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted" x-text="'Subject ' + (index + 1)"></span>
                        <button
                            type="button"
                            class="text-xs font-semibold text-red-600 hover:text-red-700 disabled:opacity-40"
                            @click="remove(index)"
                            :disabled="rows.length === 1"
                        >Remove</button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="block sm:col-span-2 lg:col-span-1">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted">Name</span>
                            <input
                                type="text"
                                :name="'subjects[' + index + '][name]'"
                                x-model="row.name"
                                required
                                maxlength="128"
                                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                                placeholder="Subject name"
                            >
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted">Semester / level</span>
                            <select
                                :name="'subjects[' + index + '][academic_level_id]'"
                                x-model="row.academic_level_id"
                                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                            >
                                <option value="">Select…</option>
                                <template x-for="level in levels" :key="level.id">
                                    <option :value="level.id" x-text="level.name"></option>
                                </template>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted">Code (optional)</span>
                            <input
                                type="text"
                                :name="'subjects[' + index + '][code]'"
                                x-model="row.code"
                                maxlength="32"
                                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                            >
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted">Sort</span>
                            <input
                                type="number"
                                :name="'subjects[' + index + '][sort_order]'"
                                x-model="row.sort_order"
                                min="0"
                                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                            >
                        </label>
                    </div>
                </div>
            </template>

            @error('subjects')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
            @error('subjects.0.name')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
            @error('subjects.0.academic_level_id')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button
                    type="button"
                    @click="add()"
                    class="inline-flex items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted"
                >
                    <x-icons name="plus" class="h-4 w-4" />
                    Add another subject
                </button>
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">
                    Save subjects
                </button>
                <a href="{{ route('academic.subjects.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
