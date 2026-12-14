@props([
    'icon',
    'label',
    'href' => null,
    'type' => 'button',
    'variant' => 'default',
    'disabled' => false,
    'compact' => false,
])

@php
    $iconBox = $compact
        ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition'
        : 'inline-flex h-9 w-9 items-center justify-center rounded-lg border transition';
    $variants = [
        'default' => 'border-border bg-surface text-ink-muted group-hover:border-accent/40 group-hover:bg-accent-soft group-hover:text-accent',
        'success' => 'border-emerald-300 bg-emerald-100 text-emerald-800 group-hover:border-emerald-400 group-hover:bg-emerald-200',
        'warning' => 'border-amber-300 bg-amber-100 text-amber-800 group-hover:border-amber-400 group-hover:bg-amber-200',
        'info' => 'border-sky-300 bg-sky-100 text-sky-800 group-hover:border-sky-400 group-hover:bg-sky-200',
        'danger' => 'border-red-300 bg-red-100 text-red-800 group-hover:border-red-400 group-hover:bg-red-200',
    ];
    $iconClass = $iconBox.' '.($variants[$variant] ?? $variants['default']);
    $wrapper = $compact
        ? 'group inline-flex min-w-[2.25rem] flex-col items-center gap-1 text-center transition focus:outline-none'
        : 'group inline-flex min-w-[3rem] flex-col items-center gap-1 text-center transition focus:outline-none';
    $labelClass = $compact
        ? 'max-w-[2.75rem] text-[9px] font-semibold leading-none text-ink-muted group-hover:text-ink'
        : 'max-w-[4rem] text-[10px] font-semibold leading-tight text-ink-muted group-hover:text-ink';
@endphp

@if ($disabled)
    <span {{ $attributes->merge(['class' => $wrapper.' cursor-not-allowed opacity-40']) }} aria-disabled="true">
        <span class="{{ $iconClass }}">
            <x-icons :name="$icon" class="h-4 w-4 shrink-0" />
        </span>
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </span>
@elseif ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $wrapper, 'aria-label' => $label]) }}>
        <span class="{{ $iconClass }}">
            <x-icons :name="$icon" class="h-4 w-4 shrink-0" />
        </span>
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $wrapper, 'aria-label' => $label]) }}>
        <span class="{{ $iconClass }}">
            <x-icons :name="$icon" class="h-4 w-4 shrink-0" />
        </span>
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </button>
@endif
