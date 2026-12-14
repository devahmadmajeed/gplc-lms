@props([
    'avatarUrl' => null,
    'name' => '',
    'changePasswordRoute' => null,
    'profileRoute' => null,
    'logoutRoute' => null,
])
<details class="group relative inline-block text-left">
    <summary class="inline-flex cursor-pointer list-none items-center gap-1 whitespace-nowrap rounded-full border border-border bg-surface-muted py-1 pl-1 pr-1.5 shadow-sm transition hover:border-border-strong [&::-webkit-details-marker]:hidden" aria-label="Account menu for {{ $name }}">
        @if ($avatarUrl)
            <img src="{{ $avatarUrl }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-full object-cover shadow-sm ring-2 ring-white">
        @else
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">
                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
            </span>
        @endif
        <x-icons name="chevron-down" class="h-3.5 w-3.5 shrink-0 text-ink-muted transition-transform duration-200 group-open:rotate-180" />
    </summary>
    <div class="absolute right-0 z-30 mt-1 min-w-[11rem] rounded-xl border border-border bg-surface py-1 shadow-lg ring-1 ring-black/5">
        @if ($profileRoute)
            <a href="{{ $profileRoute }}" class="block px-3 py-2 text-sm font-medium text-ink hover:bg-surface-muted">My profile</a>
        @endif
        @if ($changePasswordRoute)
            <a href="{{ $changePasswordRoute }}" class="block px-3 py-2 text-sm font-medium text-ink hover:bg-surface-muted">Change password</a>
        @endif
        <form method="post" action="{{ $logoutRoute ?? route('logout') }}">
            @csrf
            <button type="submit" class="block w-full px-3 py-2 text-left text-sm font-medium text-ink hover:bg-surface-muted">Log out</button>
        </form>
    </div>
</details>
