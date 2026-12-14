@extends('layouts.app')
@section('title', 'Expense categories — '.config('app.name'))
@section('heading', 'Expense categories')
@section('content')
    @include('lms.partials.flash-alerts')

    @php $accountsNav = 'categories'; @endphp

    @include('lms.accounting.partials.subnav')

    <p class="mb-4 text-sm text-ink-muted">Categories are sorted alphabetically. Each expense must belong to a category.</p>

    <x-lms.data-shell title="Add category">
        <form method="post" action="{{ route('accounting.expense-categories.store') }}" class="flex flex-wrap items-end gap-4">
            @csrf
            <label class="block min-w-[14rem] flex-1">
                <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Category name</span>
                <input type="text" name="name" required maxlength="128" placeholder="Refreshment" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
            </label>
            <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Add category</button>
        </form>
    </x-lms.data-shell>

    <x-lms.data-shell title="All categories" class="mt-4">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[24rem] text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Name</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($allCategories as $category)
                        <tr>
                            <td class="py-3 pr-4">
                                <form method="post" action="{{ route('accounting.expense-categories.update', $category) }}" id="category-form-{{ $category->id }}" class="max-w-md">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $category->name }}" required maxlength="128" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                                </form>
                            </td>
                            <td class="py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <x-lms.icon-action-stacked compact type="submit" form="category-form-{{ $category->id }}" icon="cog" label="Update" variant="warning" />
                                    <form method="post" action="{{ route('accounting.expense-categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?');">
                                        @csrf
                                        @method('DELETE')
                                        <x-lms.icon-action-stacked compact type="submit" icon="trash" label="Delete" variant="danger" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-10 text-center text-ink-muted">No categories yet. Add Refreshment, Stationery, Travel, etc.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
