@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\LibraryCategory> $categories */
@endphp
<div
    x-show="categoriesOpen"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="library-categories-modal-title"
    @keydown.escape.window="if (categoriesOpen) categoriesOpen = false"
>
    <div class="absolute inset-0 bg-black/45" @click="categoriesOpen = false"></div>

    <div class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-border bg-surface shadow-float sm:rounded-2xl">
        <header class="flex shrink-0 items-start justify-between gap-3 border-b border-border px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <h2 id="library-categories-modal-title" class="text-lg font-semibold text-ink">Manage categories</h2>
                <p class="mt-0.5 text-sm text-ink-muted">{{ \App\Support\LibraryBrand::label($libraryBrand) }} only.</p>
            </div>
            <button
                type="button"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border text-ink-muted transition hover:bg-surface-muted hover:text-ink"
                @click="categoriesOpen = false"
                aria-label="Close"
            >
                <span class="text-lg leading-none" aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-4 py-4 sm:px-5">
            @if ($errors->has('name') || $errors->has('category'))
                <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
                    {{ $errors->first('name') ?: $errors->first('category') }}
                </div>
            @endif

            <form method="post" action="{{ library_route('categories.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="library" value="{{ $libraryBrand }}">
                <label class="block min-w-[12rem] flex-1">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Category name</span>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="128"
                        placeholder="e.g. Law, Reference"
                        class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">
                    Add
                </button>
            </form>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">Existing categories</p>
                <ul class="divide-y divide-border/80 rounded-xl border border-border">
                    @forelse ($categories as $category)
                        <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-sm">
                            <span class="min-w-0 truncate font-medium text-ink">{{ $category->name }}</span>
                            <form
                                method="post"
                                action="{{ library_route('categories.destroy', $category) }}"
                                class="shrink-0"
                                onsubmit="return confirm('Remove this category?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-700">Remove</button>
                            </form>
                        </li>
                    @empty
                        <li class="px-3.5 py-8 text-center text-sm text-ink-muted">No categories yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
