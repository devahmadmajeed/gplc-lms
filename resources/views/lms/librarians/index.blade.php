@extends('layouts.app')
@section('title', 'Librarians — '.config('app.name'))
@section('heading', 'Librarians')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (session('new_librarian_credentials'))
        @php $c = session('new_librarian_credentials'); @endphp
        <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-bold text-amber-950">Staff portal sign-in (name + password).</p>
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
            <p class="mt-3 text-xs text-amber-900/90">Librarians use the <strong>teacher sign-in</strong> page with this name and password. After login they only see library tools.</p>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('librarians.create') }}" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add librarian</a>
    </div>

    <form
        method="get"
        action="{{ route('librarians.index') }}"
        class="mb-6 space-y-3 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5"
        x-data="{ debounce: null, queueSubmit() { clearTimeout(this.debounce); this.debounce = setTimeout(() => { if (typeof this.$el.requestSubmit === 'function') { this.$el.requestSubmit(); } else { this.$el.submit(); } }, 350); } }"
    >
        <div class="flex flex-wrap items-end gap-3">
            <label class="block min-w-[12rem] flex-1">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Search name or email</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Librarian name or email"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                    @input="queueSubmit()"
                >
            </label>
            <a href="{{ route('librarians.index') }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:bg-surface-muted">Reset</a>
        </div>
    </form>

    <x-lms.data-shell title="All librarians">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-4">Name</th>
                        <th class="pb-2 pr-4">Email</th>
                        <th class="pb-2 pr-4">Password</th>
                        <th class="pb-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($librarians as $row)
                        <tr class="border-b border-border/70 align-top" x-data="{ editing: false, deleting: false }">
                            <td class="py-2.5 pr-4 font-medium text-ink">{{ $row->name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-sm text-ink-muted">{{ $row->email ?: '—' }}</td>
                            @include('lms.partials.portal-password-inline-edit', [
                                'formAction' => route('librarians.accounts.update', $row),
                                'password' => $row->portal_password,
                                'hiddenFields' => ['q' => $q],
                                'profileEditUrl' => route('librarians.edit', $row),
                                'simpleDeleteAction' => route('librarians.destroy', $row),
                                'simpleDeleteConfirm' => 'Remove this librarian account?',
                                'cellClass' => 'min-w-0 py-2.5 pr-4 font-mono text-sm text-ink',
                                'actionsCellClass' => 'shrink-0 whitespace-nowrap py-2.5 text-right align-top',
                            ])
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-sm text-ink-muted">No librarians yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $librarians->links() }}</div>
    </x-lms.data-shell>
@endsection
