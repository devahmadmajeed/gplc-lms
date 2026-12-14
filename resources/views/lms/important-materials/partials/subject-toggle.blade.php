@php
    /** @var \App\Models\Subject $subject */
    /** @var \App\Models\Batch|null $batch */
    /** @var \App\Models\ImportantStudyMaterial|null $hub */
    $readOnly = $readOnly ?? false;
    $open = $open ?? false;
    $sharedSectionNames = $sharedSectionNames ?? collect();
    $headingSuffix = filled($headingSuffix ?? null) ? (string) $headingSuffix : null;
    $attachments = $hub?->contentMaterial()->attachments ?? collect();
    $docCount = $attachments->filter(fn ($a) => ! $a->isVideo())->count();
    $videoCount = $attachments->filter(fn ($a) => $a->isVideo())->count();
    $toggleId = 'subject-material-'.$subject->id.($hub ? '-'.$hub->id : '');
@endphp
<details
    id="{{ $toggleId }}"
    class="js-subject-material overflow-hidden rounded-2xl border border-border bg-surface shadow-card"
    @if ($open) open @endif
>
    <summary class="ism-toggle-summary flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-indigo-700 to-violet-700 px-4 py-3.5 text-white sm:gap-3 sm:px-5">
        <span class="flex min-w-0 items-center gap-2">
            <svg class="ism-toggle-arrow h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
            <span class="truncate text-base font-semibold">
                {{ $subject->name }}
                @if ($headingSuffix)
                    <span class="font-medium opacity-90">· {{ $headingSuffix }}</span>
                @endif
            </span>
        </span>
        <span class="flex shrink-0 flex-wrap items-center gap-2 text-[11px] font-semibold">
            <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $docCount }} docs</span>
            <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $videoCount }} videos</span>
        </span>
    </summary>
    <div class="border-t border-border/80 p-4 sm:p-5">
        @if (! $readOnly && $sharedSectionNames->isNotEmpty())
            <p class="mb-4 rounded-lg border border-indigo-200 bg-indigo-50/60 px-3 py-2 text-xs leading-relaxed text-indigo-950">
                Shared with {{ $sharedSectionNames->join(', ') }} (same semester).
            </p>
        @endif
        @include('lms.important-materials.partials.subject-panel', [
            'batch' => $batch,
            'subject' => $subject,
            'hub' => $hub,
            'readOnly' => $readOnly,
        ])
    </div>
</details>
