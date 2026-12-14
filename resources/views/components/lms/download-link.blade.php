@props(['href', 'label' => 'Download'])
<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center gap-1.5 rounded-lg bg-accent px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-accent-hover']) }}
>
    <x-icons name="download" class="h-3.5 w-3.5 shrink-0" />
    <span class="truncate">{{ $label }}</span>
</a>
