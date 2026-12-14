@extends('layouts.app')
@section('title', 'Manage syllabus breakdown — '.config('app.name'))
@section('heading', 'Manage syllabus breakdown')
@section('container_class', 'max-w-[90rem]')
@section('content')
    <style>
        .week-toggle-summary::-webkit-details-marker {
            display: none;
        }
        .week-toggle-arrow {
            transition: transform 0.2s ease;
        }
        details[open] > .week-toggle-summary .week-toggle-arrow {
            transform: rotate(90deg);
        }
    </style>
    @include('lms.partials.flash-alerts')
    @php
        $topicsByWeek = $workingOutline->topics->groupBy(fn ($topic) => (int) ($topic->week_number ?: 1));
    @endphp
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ staff_route('course-outlines.index') }}" class="text-sm font-semibold text-accent">← Back to syllabus breakdown</a>
        <form method="post" action="{{ staff_route('course-outlines.destroy', $outline) }}" onsubmit="return confirm('Delete this syllabus breakdown?')">
            @csrf @method('DELETE')
            <button type="submit" class="text-sm font-semibold text-red-700">Delete syllabus</button>
        </form>
    </div>

    @if ($linkTargets->isNotEmpty())
        <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50/80 p-4 shadow-sm sm:p-5">
            <p class="text-sm font-semibold text-indigo-950">Share with another section</p>
            <p class="mt-1 text-xs leading-relaxed text-indigo-900/90">
                Link <strong class="text-ink">{{ $workingOutline->subject->name }}</strong> to another section where you teach the same subject.
                Students in both sections see the same syllabus, topics, and files — you only maintain it once.
            </p>
            <form method="post" action="{{ staff_route('course-outlines.link', $outline) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <label class="block min-w-[14rem] flex-1">
                    <span class="mb-1 block text-xs font-semibold uppercase text-indigo-900">Target section</span>
                    <select name="target_batch_id" required class="w-full rounded-xl border border-indigo-200 bg-white px-3 py-2.5 text-sm text-ink">
                        <option value="">Choose section…</option>
                        @foreach ($linkTargets as $batch)
                            <option value="{{ $batch->id }}" @selected((int) old('target_batch_id') === (int) $batch->id)>
                                {{ $batch->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    Share outline
                </button>
            </form>
            @error('target_batch_id')
                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>
    @endif

    @if ($copyTargets->isNotEmpty())
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 shadow-sm sm:p-5">
            <p class="text-sm font-semibold text-emerald-950">Copy to another section (independent copy)</p>
            <p class="mt-1 text-xs leading-relaxed text-emerald-900/90">
                Duplicate this weekly breakdown to another section where you teach <strong class="text-ink">{{ $workingOutline->subject->name }}</strong>.
                Topics and files are copied — each section can then be edited separately.
            </p>
            <form method="post" action="{{ staff_route('course-outlines.copy', $outline) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <label class="block min-w-[14rem] flex-1">
                    <span class="mb-1 block text-xs font-semibold uppercase text-emerald-900">Target section</span>
                    <select name="target_batch_id" required class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-sm text-ink">
                        <option value="">Choose section…</option>
                        @foreach ($copyTargets as $batch)
                            <option value="{{ $batch->id }}" @selected((int) old('target_batch_id') === (int) $batch->id)>
                                {{ $batch->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                    Copy outline
                </button>
            </form>
            @error('target_batch_id')
                <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="space-y-8">
        <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
            <h3 class="mb-1 text-sm font-semibold text-ink">Syllabus breakdown (16 weeks)</h3>
            <div class="space-y-3">
                @for ($week = 1; $week <= 16; $week++)
                    @php
                        $weekTopics = $topicsByWeek->get($week, collect());
                    @endphp
                    <details class="overflow-hidden rounded-2xl border shadow-sm" style="border-color: rgba(175, 37, 26, 0.35); background-color: rgba(175, 37, 26, 0.06);" @if ($week === 1) open @endif>
                        <summary class="week-toggle-summary flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-white" style="background-color: #af251a;">
                            <span class="flex items-center gap-2">
                                <svg class="week-toggle-arrow h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                                <span class="font-bold tracking-wide">Week {{ $week }}</span>
                            </span>
                            <span class="js-week-count rounded-full px-2.5 py-1 text-xs font-bold" style="background-color: rgba(255,255,255,0.92); color: #af251a;">{{ $weekTopics->count() }} topics</span>
                        </summary>
                        <div class="space-y-4 border-t bg-white/70 p-4" style="border-color: rgba(175, 37, 26, 0.2);">
                            <form
                                method="post"
                                action="{{ staff_route('course-outlines.topics.store', $outline) }}"
                                data-no-reload
                                data-ajax-insert=".week-topics-list[data-week-list='{{ $week }}']"
                                data-ajax-empty-hide=".js-week-empty-{{ $week }}"
                                class="grid gap-3 rounded-xl border border-sky-200 bg-white p-3 md:grid-cols-[1fr_auto]"
                                data-week="{{ $week }}"
                            >
                                @csrf
                                <input type="hidden" name="week_number" value="{{ $week }}">
                                <label class="block">
                                    <span class="mb-1.5 block text-xs font-semibold uppercase text-sky-700">Topic / chapter title</span>
                                    <input name="title" required maxlength="255" class="w-full rounded-xl border border-sky-200 px-3 py-2.5 text-sm" placeholder="e.g. Constitutional Framework">
                                </label>
                                <button type="submit" data-ajax-loading-label="Adding…" class="self-end rounded-xl px-4 py-2.5 text-sm font-semibold text-white" style="background-color: #af251a;">+ Add topic</button>
                            </form>

                            <div class="week-topics-list divide-y divide-slate-200/80 overflow-hidden rounded-lg border border-slate-200/80" data-week-list="{{ $week }}">
                                @forelse ($weekTopics as $topic)
                                    @include('lms.course-outlines.partials.topic-card', ['outline' => $outline, 'topic' => $topic])
                                @empty
                                    <p class="js-week-empty-{{ $week }} text-sm text-ink-muted">No topics for this week yet.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>
                @endfor
            </div>
        </div>

        @if ($workingOutline->topics->isEmpty())
            <div class="rounded-2xl border border-border bg-surface p-6 text-sm text-ink-muted shadow-card">No topics added yet. Start from Week 1 panel above.</div>
        @endif
    </div>
@endsection
