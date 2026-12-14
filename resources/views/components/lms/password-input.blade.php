@props([
    'name',
    'label' => null,
    'required' => false,
    'autocomplete' => 'current-password',
    'placeholder' => null,
])

<label {{ $attributes->only('class')->merge(['class' => 'block']) }} x-data="{ show: false }">
    @if ($label)
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">{{ $label }}</span>
    @endif
    <div class="relative">
        <input
            :type="show ? 'text' : 'password'"
            name="{{ $name }}"
            @if ($required) required @endif
            autocomplete="{{ $autocomplete }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->except('class')->merge(['class' => 'w-full rounded-xl border border-border px-3 py-2.5 pe-10 text-sm']) }}
        >
        <button
            type="button"
            class="absolute inset-y-0 end-0 flex items-center px-3 text-ink-muted transition hover:text-ink"
            @click="show = !show"
            :aria-label="show ? 'Hide password' : 'Show password'"
        >
            <span x-show="!show">
                <x-icons name="eye" class="h-4 w-4" />
            </span>
            <span x-show="show" x-cloak>
                <x-icons name="eye-slash" class="h-4 w-4" />
            </span>
        </button>
    </div>
    @if (trim($slot) !== '')
        {{ $slot }}
    @endif
</label>
