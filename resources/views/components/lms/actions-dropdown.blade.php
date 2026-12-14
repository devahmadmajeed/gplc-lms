@props([
    'label' => 'Actions',
    'iconOnly' => false,
    'exclusiveGroup' => null,
    'menuId' => null,
    'placement' => 'auto',
])
@php
    $menuId = $menuId ?? 'actions-'.uniqid('', true);
    $triggerClass = $iconOnly
        ? 'lms-actions-trigger inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border bg-surface text-ink-muted shadow-sm hover:bg-surface-muted hover:text-ink'
        : 'lms-actions-trigger flex items-center gap-1 rounded-lg border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink shadow-sm hover:bg-surface-muted';
@endphp
<div
    class="relative inline-block text-left"
    x-data="lmsActionsDropdown({ menuId: @js($menuId), exclusiveGroup: @js($exclusiveGroup), placement: @js($placement) })"
>
    <button
        type="button"
        x-ref="trigger"
        @click="toggleMenu()"
        class="{{ $triggerClass }}"
        :aria-expanded="menuOpen"
        aria-haspopup="true"
        @if ($iconOnly) aria-label="{{ $label }}" @endif
    >
        @unless ($iconOnly)
            <span>{{ $label }}</span>
        @endunless
        <svg class="{{ $iconOnly ? 'h-5 w-5' : 'h-4 w-4 text-ink-muted' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M10 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm0 5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm0 5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z" />
        </svg>
    </button>
    <template x-teleport="body">
        <div
            x-ref="menu"
            x-show="menuOpen"
            x-cloak
            @click.outside="closeMenu()"
            @click="if ($event.target.closest('[role=menuitem]')) closeMenu()"
            :style="menuStyle"
            class="fixed z-[200] w-max min-w-[11rem] max-w-[calc(100vw-1rem)] rounded-xl border border-border bg-surface py-1 shadow-xl ring-1 ring-black/5"
            role="menu"
        >
            {{ $slot }}
        </div>
    </template>
</div>
