@props([
    'notifications' => [],
    'count' => 0,
])
<div class="relative shrink-0" x-data="studentNotificationBell()" @keydown.escape.window="closeMenu()">
    <button
        type="button"
        x-ref="trigger"
        class="relative rounded-xl border border-border bg-surface p-2 text-ink-muted transition hover:border-border-strong hover:text-accent"
        aria-label="Notifications"
        :aria-expanded="menuOpen"
        @click="toggleMenu()"
    >
        <x-icons name="bell" class="h-5 w-5" />
        @if ($count > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-h-[1.125rem] min-w-[1.125rem] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white">
                {{ $count > 99 ? '99+' : $count }}
            </span>
        @endif
    </button>

    <template x-teleport="body">
        <div
            x-show="menuOpen"
            x-cloak
            x-ref="menu"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            :style="menuStyle"
            @click.outside="if (!$refs.trigger?.contains($event.target)) closeMenu()"
            class="overflow-hidden rounded-2xl border border-border bg-surface shadow-xl ring-1 ring-black/5"
            role="dialog"
            aria-label="Notifications"
        >
            <div class="border-b border-border bg-surface-muted/40 px-4 py-3">
                <p class="text-sm font-bold text-ink">Notifications</p>
            </div>

            @if (($notifications ?? []) === [])
            @else
                <div class="max-h-[min(24rem,60vh)] divide-y divide-border/80 overflow-y-auto">
                    @foreach ($notifications as $notification)
                        <x-lms.student-notification-row :notification="$notification" compact />
                    @endforeach
                </div>
            @endif

            <div class="border-t border-border bg-surface-muted/30 px-4 py-3">
                <a href="{{ route('student.notifications') }}" class="text-xs font-semibold text-accent hover:text-accent-hover">View all notifications</a>
            </div>
        </div>
    </template>
</div>
