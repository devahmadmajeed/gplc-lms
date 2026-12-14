@props([
    'icon',
    'label',
    'href' => null,
    'type' => 'button',
    'variant' => 'default',
])

@php
    $base = 'group relative inline-flex h-9 w-9 items-center justify-center rounded-lg border transition focus:outline-none focus:ring-2 focus:ring-accent/30';
    $variants = [
        'default' => 'border-border bg-surface text-ink-muted hover:border-accent/40 hover:bg-accent-soft hover:text-accent',
        'danger' => 'border-red-200 bg-red-50 text-red-700 hover:border-red-400 hover:bg-red-100',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:border-emerald-400',
    ];
    $class = $base.' '.($variants[$variant] ?? $variants['default']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class, 'title' => $label, 'aria-label' => $label]) }}>
        <x-icons :name="$icon" class="h-4 w-4 shrink-0" />
        <span class="pointer-events-none absolute -top-9 left-1/2 z-20 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-semibold text-white shadow-lg group-hover:block group-focus:block">{{ $label }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class, 'title' => $label, 'aria-label' => $label]) }}>
        <x-icons :name="$icon" class="h-4 w-4 shrink-0" />
        <span class="pointer-events-none absolute -top-9 left-1/2 z-20 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-semibold text-white shadow-lg group-hover:block group-focus:block">{{ $label }}</span>
    </button>
@endif
