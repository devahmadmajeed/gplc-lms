@extends('layouts.app')
@section('title', 'Tutorial videos — '.config('app.name'))
@section('heading', 'Tutorial videos')
@section('content')
    @include('lms.settings.partials.nav')

    @include('lms.partials.flash-alerts')

    @php
        $initialRows = old('tutorial_videos');
        if ($initialRows === null) {
            $initialRows = collect($tutorialVideos)->map(fn ($v) => ['url' => $v['url'], 'title' => $v['title']])->values()->all();
        }
        if ($initialRows === []) {
            $initialRows = [['url' => '', 'title' => '']];
        }
    @endphp

    <form
        method="post"
        action="{{ route('settings.tutorial-videos.update') }}"
        class="mt-6 space-y-6"
        x-data="{
            rows: @js($initialRows),
            addRow() { this.rows.push({ url: '', title: '' }); },
            removeRow(i) { this.rows.splice(i, 1); if (this.rows.length === 0) this.rows.push({ url: '', title: '' }); },
        }"
    >
        @csrf
        @method('PUT')

        <x-lms.data-shell title="Dashboard tutorial videos">
            <div class="space-y-4">
                <template x-for="(row, index) in rows" :key="index">
                    <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted" x-text="'Video ' + (index + 1)"></span>
                            <button
                                type="button"
                                @click="removeRow(index)"
                                class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50"
                                x-show="rows.length > 1"
                            >Remove</button>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block text-xs font-semibold text-ink-muted">YouTube link</span>
                                <input
                                    type="url"
                                    :name="'tutorial_videos[' + index + '][url]'"
                                    x-model="row.url"
                                    maxlength="512"
                                    placeholder="https://www.youtube.com/watch?v=..."
                                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                                />
                            </label>
                            <label class="block sm:col-span-2">
                                <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Title <span class="font-normal text-ink-muted">(optional)</span></span>
                                <input
                                    type="text"
                                    :name="'tutorial_videos[' + index + '][title]'"
                                    x-model="row.title"
                                    maxlength="255"
                                    placeholder="Auto-filled from YouTube if empty"
                                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                                />
                            </label>
                        </div>
                    </div>
                </template>
            </div>

            <button
                type="button"
                @click="addRow()"
                class="mt-4 rounded-xl border border-dashed border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent"
            >
                + Add video
            </button>

            @error('tutorial_videos')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
            @if ($errors->has('tutorial_videos.*.url'))
                <p class="mt-2 text-xs font-medium text-red-600">{{ $errors->first('tutorial_videos.*.url') }}</p>
            @endif
        </x-lms.data-shell>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-card transition hover:bg-accent-hover">
                Save tutorial videos
            </button>
        </div>
    </form>
@endsection