@props([
    'notification',
    'compact' => false,
])
@php
    $type = (string) ($notification['type'] ?? '');
    $icon = match ($type) {
        'assignment' => 'clipboard',
        'quiz' => 'academic-cap',
        'fee' => 'banknotes',
        'feedback' => 'chat',
        default => 'bell',
    };
@endphp
<a
    href="{{ $notification['url'] ?? '#' }}"
    {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl px-3 py-2.5 transition hover:bg-surface-muted']) }}
>
    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-surface-muted text-ink-muted">
        <x-icons :name="$icon" class="h-4 w-4" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="flex flex-wrap items-center gap-2">
            <span class="text-[10px] font-bold uppercase tracking-wide text-ink-muted">{{ $notification['type_label'] ?? 'Notice' }}</span>
            @if (! empty($notification['status']))
                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $notification['status_class'] ?? 'bg-slate-100 text-slate-700' }}">{{ $notification['status'] }}</span>
            @endif
        </span>
        <span @class(['block font-semibold text-ink', 'text-sm' => $compact, 'text-base' => ! $compact])>{{ $notification['title'] ?? 'Notification' }}</span>
        @if (! empty($notification['body']))
            <span class="mt-0.5 block text-xs text-ink-muted">{{ $notification['body'] }}</span>
        @endif
    </span>
</a>
