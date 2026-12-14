<div class="flex flex-wrap gap-2 border-b border-border pb-4">
    <a href="{{ route('settings.index') }}" @class([
        'rounded-lg px-3 py-2 text-sm font-semibold',
        request()->routeIs('settings.index', 'settings.update') ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink',
    ])>General</a>
    <a href="{{ route('settings.tutorial-videos') }}" @class([
        'rounded-lg px-3 py-2 text-sm font-semibold',
        request()->routeIs('settings.tutorial-videos*') ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink',
    ])>Tutorial videos</a>
    <a href="{{ route('settings.users.index') }}" @class([
        'rounded-lg px-3 py-2 text-sm font-semibold',
        request()->routeIs('settings.users.*') ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink',
    ])>Staff users</a>
    <a href="{{ route('settings.roles') }}" @class([
        'rounded-lg px-3 py-2 text-sm font-semibold',
        request()->routeIs('settings.roles') ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink',
    ])>Roles</a>
    <a href="{{ route('settings.audit') }}" @class([
        'rounded-lg px-3 py-2 text-sm font-semibold',
        request()->routeIs('settings.audit') ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink',
    ])>Audit</a>
</div>