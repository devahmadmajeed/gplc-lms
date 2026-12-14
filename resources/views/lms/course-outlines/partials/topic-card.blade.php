@php
    $completionState = $topic->completionUiState();
    $rowClasses = match ($completionState) {
        'completed' => 'border-l-emerald-600 bg-emerald-200/90',
        'incomplete' => 'border-l-amber-500 bg-amber-100',
        default => 'border-l-amber-300 bg-amber-50',
    };
@endphp
<article
    id="topic-card-{{ $topic->id }}"
    class="js-topic-card border-b border-slate-200/80 last:border-b-0 {{ $rowClasses }} border-l-4"
    x-data="{ editing: false, showIncomplete: false }"
>
    <div class="flex flex-wrap items-center gap-2 px-3 py-2.5">
        <span class="js-topic-title min-w-0 flex-1 text-sm font-medium text-slate-900" title="{{ $topic->title }}">{{ $topic->title }}</span>

        @unless ($topic->isCompleted())
            <form method="post" action="{{ staff_route('course-outlines.topics.completion', [$outline, $topic]) }}" data-no-reload data-ajax-reset="false" class="inline">
                @csrf @method('PATCH')
                <input type="hidden" name="completion_status" value="completed">
                <button type="submit" data-ajax-loading-label="…" class="rounded-md px-2 py-1 text-[11px] font-semibold text-emerald-900 underline decoration-emerald-700 underline-offset-2 hover:bg-emerald-300/50">Mark complete</button>
            </form>
        @endunless

        <button type="button" @click="showIncomplete = !showIncomplete; editing = false" class="rounded-md border border-amber-500 px-2 py-1 text-[11px] font-semibold {{ $topic->isIncomplete() ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-950 hover:bg-amber-200' }}">Incomplete</button>
        <button type="button" @click="editing = !editing; showIncomplete = false" class="rounded-md border border-slate-300 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
        <form method="post" action="{{ staff_route('course-outlines.topics.destroy', [$outline, $topic]) }}" data-no-reload data-confirm="Delete this topic?" data-ajax-remove="#topic-card-{{ $topic->id }}" class="inline">
            @csrf @method('DELETE')
            <button type="submit" class="rounded-md px-2 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50">Delete</button>
        </form>
    </div>

    @if ($topic->isIncomplete() && filled($topic->incomplete_reason))
        <p class="border-t border-amber-300/60 px-3 py-1.5 text-xs text-amber-950"><span class="font-semibold">Reason:</span> {{ $topic->incomplete_reason }}</p>
    @endif

    <form
        x-show="showIncomplete"
        x-cloak
        method="post"
        action="{{ staff_route('course-outlines.topics.completion', [$outline, $topic]) }}"
        data-no-reload
        data-ajax-reset="false"
        class="flex flex-wrap items-end gap-2 border-t border-amber-300/60 bg-amber-50 px-3 py-2"
    >
        @csrf @method('PATCH')
        <input type="hidden" name="completion_status" value="incomplete">
        <label class="min-w-[12rem] flex-1">
            <span class="sr-only">Incomplete reason</span>
            <input type="text" name="incomplete_reason" required maxlength="2000" value="{{ $topic->incomplete_reason }}" placeholder="Reason (required)" class="lms-select w-full rounded-lg border border-amber-400 bg-white px-2.5 py-1.5 text-xs">
        </label>
        <button type="submit" data-ajax-loading-label="Saving…" class="rounded-md bg-amber-600 px-3 py-1.5 text-[11px] font-semibold text-white">Save</button>
    </form>

    <form
        x-show="editing"
        x-cloak
        method="post"
        action="{{ staff_route('course-outlines.topics.update', [$outline, $topic]) }}"
        data-no-reload
        data-ajax-reset="false"
        class="flex flex-wrap items-end gap-2 border-t border-slate-200 bg-slate-50/80 px-3 py-2"
        @submit="editing = false"
    >
        @csrf @method('PUT')
        <label class="min-w-[10rem] flex-1">
            <span class="sr-only">Topic title</span>
            <input name="title" required maxlength="255" value="{{ $topic->title }}" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
        </label>
        <label class="w-28 shrink-0">
            <span class="sr-only">Week</span>
            <select name="week_number" class="lms-select w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                @for ($wn = 1; $wn <= 16; $wn++)
                    <option value="{{ $wn }}" @selected((int) $topic->week_number === $wn)>Wk {{ $wn }}</option>
                @endfor
            </select>
        </label>
        <button type="submit" data-ajax-loading-label="Saving…" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700">Update</button>
        <span class="js-ajax-form-status hidden text-xs font-semibold text-emerald-700"></span>
    </form>
</article>
