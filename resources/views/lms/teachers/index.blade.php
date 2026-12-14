@extends('layouts.app')
@section('title', 'Teachers — '.config('app.name'))
@section('heading', 'Teachers')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (session('new_teacher_credentials'))
        @php $c = session('new_teacher_credentials'); @endphp
        <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-bold text-amber-950">Teacher portal sign-in (also on their profile after save).</p>
            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="font-semibold text-ink-muted">Name (login)</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $c['name'] ?? '' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-ink-muted">Password</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $c['password'] ?? '' }}</dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-amber-900/90">Teachers use the <strong>teacher sign-in</strong> page with this name and password.</p>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1 rounded-xl border border-border bg-surface p-1 text-sm shadow-sm">
            <a
                href="{{ route('teachers.index', array_filter(['status' => 'active', 'q' => $q])) }}"
                class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? 'active') === 'active' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
            >Active</a>
            <a
                href="{{ route('teachers.index', array_filter(['status' => 'resigned', 'q' => $q])) }}"
                class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? '') === 'resigned' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
            >Resigned</a>
            <a
                href="{{ route('teachers.index', array_filter(['status' => 'all', 'q' => $q])) }}"
                class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? '') === 'all' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
            >All</a>
        </div>
        <a href="{{ route('teachers.create') }}" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add teacher</a>
    </div>

    <form
        method="get"
        action="{{ route('teachers.index') }}"
        class="mb-6 space-y-3 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5"
        x-data="{ debounce: null, queueSubmit() { clearTimeout(this.debounce); this.debounce = setTimeout(() => { if (typeof this.$el.requestSubmit === 'function') { this.$el.requestSubmit(); } else { this.$el.submit(); } }, 350); } }"
    >
        <input type="hidden" name="status" value="{{ $status ?? 'active' }}">
        <div class="flex flex-wrap items-end gap-3">
            <label class="block min-w-[12rem] flex-1">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search name or email</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Teacher name or email"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    @input="queueSubmit()"
                >
            </label>
            <a href="{{ route('teachers.index', ['status' => $status ?? 'active']) }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Reset</a>
        </div>
    </form>

    <x-lms.data-shell :title="match ($status ?? 'active') {
        'resigned' => 'Resigned teachers',
        'all' => 'All teachers',
        default => 'Active teachers',
    }">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-3"></th>
                        <th class="pb-2 pr-4">Name</th>
                        <th class="pb-2 pr-4">Email</th>
                        <th class="pb-2 pr-4">{{ ($status ?? '') === 'resigned' ? 'Resigned on' : 'Password' }}</th>
                        <th class="pb-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teachers as $t)
                        @php $thumb = $t->picturePublicUrl(); @endphp
                        <tr class="border-b border-border/70 align-top {{ $t->hasResigned() ? 'bg-amber-50/30' : '' }}" x-data="{ editing: false, deleting: false }">
                            <td class="py-2.5 pr-3">
                                @if ($thumb)
                                    <img src="{{ $thumb }}" alt="" class="h-9 w-9 rounded-lg border border-border object-cover {{ $t->hasResigned() ? 'opacity-75 grayscale-[25%]' : '' }}">
                                @else
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-dashed border-border bg-surface-muted text-xs font-bold {{ $t->hasResigned() ? 'text-amber-800' : 'text-accent' }}">{{ mb_substr($t->name, 0, 1) }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-4 font-medium text-ink">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="{{ $t->hasResigned() ? 'text-ink-muted' : '' }}">{{ $t->name }}</span>
                                    @if ($t->hasResigned())
                                        <span class="inline-flex rounded-md border border-amber-300 bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-950">Resigned</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5 pr-4 font-mono text-sm text-ink-muted">{{ $t->email ?: '—' }}</td>
                            @if ($t->hasResigned())
                                <td class="py-2.5 pr-4 text-sm text-ink-muted">
                                    {{ $t->resigned_at?->timezone(config('app.timezone'))->format('d M Y') ?: '—' }}
                                </td>
                                <td class="shrink-0 whitespace-nowrap py-2.5 text-right align-top">
                                    <a href="{{ route('teachers.edit', $t) }}" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted">View record</a>
                                </td>
                            @else
                                @include('lms.partials.portal-password-inline-edit', [
                                    'formAction' => route('teachers.accounts.update', $t),
                                    'password' => $t->portal_password,
                                    'hiddenFields' => ['q' => $q, 'status' => $status ?? 'active'],
                                    'profileEditUrl' => route('teachers.edit', $t),
                                    'simpleDeleteAction' => route('teachers.destroy', $t),
                                    'simpleDeleteConfirm' => 'Delete this teacher account? Batch subject assignments will be cleared.',
                                    'cellClass' => 'min-w-0 py-2.5 pr-4 font-mono text-sm text-ink',
                                    'actionsCellClass' => 'shrink-0 whitespace-nowrap py-2.5 text-right align-top',
                                ])
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-ink-muted">
                                @if (filled($q))
                                    No teachers match your search.
                                @elseif (($status ?? 'active') === 'resigned')
                                    No resigned teachers yet.
                                @else
                                    No teachers yet. Create one to assign subjects in batches.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($teachers instanceof \Illuminate\Contracts\Pagination\Paginator && $teachers->hasPages())
            <div class="mt-4">
                {{ $teachers->links() }}
            </div>
        @endif
    </x-lms.data-shell>
@endsection
