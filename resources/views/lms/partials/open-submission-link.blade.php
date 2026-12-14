@props(['url' => null, 'label' => 'Open Submission'])
@if ($url)
    <a
        href="{{ $url }}"
        target="_blank"
        rel="noopener"
        class="inline-flex max-w-full items-center gap-1 rounded-lg border border-accent/30 bg-accent-soft px-2 py-1 text-[11px] font-semibold leading-tight text-accent hover:bg-accent/10"
    >
        <x-icons name="eye" class="h-3.5 w-3.5 shrink-0" />
        <span class="truncate">{{ $label }}</span>
    </a>
@else
    <span class="text-xs text-ink-muted">—</span>
@endif
