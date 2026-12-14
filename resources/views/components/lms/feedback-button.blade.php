@props([
    'label' => 'Feedback',
    'variant' => 'prominent',
])

@php
    $variantClasses = match ($variant) {
        'menu' => 'lms-feedback-btn-menu',
        'soft' => 'lms-feedback-btn-soft',
        default => 'lms-feedback-btn',
    };
@endphp

<button
    type="button"
    @if ($variant === 'menu') role="menuitem" @endif
    {{ $attributes->merge([
        'class' => $variantClasses,
        'title' => $label,
        'aria-label' => $label,
    ]) }}
>
    <x-icons name="chat" class="h-4 w-4 shrink-0" aria-hidden="true" />
    <span>{{ $label }}</span>
</button>
