@props([
    'book',
    'compact' => false,
    'includeView' => true,
])

@php
    /** @var \App\Models\LibraryBook $book */
@endphp

<div @class(['inline-flex items-center gap-1.5', 'justify-end' => $compact])>
    @if ($includeView)
        <x-lms.icon-action
            icon="eye"
            label="View / Edit"
            :href="library_route('books.show', [$book, 'library' => \App\Support\LibraryBrand::normalize($book->library_brand)])"
        />
    @endif

    @if ($book->is_active)
        <form method="post" action="{{ library_route('books.destroy', $book) }}" class="inline" onsubmit="return confirm('Deactivate this book?');">
            @csrf
            @method('DELETE')
            <x-lms.icon-action type="submit" icon="eye-slash" label="Deactivate" variant="default" />
        </form>
        <form method="post" action="{{ library_route('books.force-destroy', $book) }}" class="inline" onsubmit="return confirm('Permanently delete this book? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <x-lms.icon-action type="submit" icon="trash" label="Delete" variant="danger" />
        </form>
    @else
        <form method="post" action="{{ library_route('books.restore', $book) }}" class="inline">
            @csrf
            <x-lms.icon-action type="submit" icon="check-circle" label="Restore" variant="success" />
        </form>
        <form method="post" action="{{ library_route('books.force-destroy', $book) }}" class="inline" onsubmit="return confirm('Permanently delete this book? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <x-lms.icon-action type="submit" icon="trash" label="Delete" variant="danger" />
        </form>
    @endif
</div>
