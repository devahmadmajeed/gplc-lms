@props([
    'session',
    'variant' => 'link',
])
@php
    $formId = 'delete-interview-sheet-'.$session->id;
    $confirmMessage = $variant === 'button'
        ? 'Applicants on this sheet will return to the start session list on the interviews page.'
        : 'Its applicants will return to the start session list.';
@endphp

<form id="{{ $formId }}" method="post" action="{{ route('interviews.destroy', $session) }}" class="hidden">
    @csrf
    @method('DELETE')
</form>

@if ($variant === 'button')
    <button
        type="button"
        class="js-lms-confirm-open rounded-xl border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-800 shadow-sm transition hover:bg-red-50"
        data-confirm-form="{{ $formId }}"
        data-confirm-title="Delete interview sheet?"
        data-confirm-message="{{ $confirmMessage }}"
        data-confirm-label="Delete sheet"
        data-confirm-variant="danger"
    >
        Delete interview sheet
    </button>
@else
    <button
        type="button"
        class="js-lms-confirm-open font-semibold text-red-700 transition hover:text-red-900"
        data-confirm-form="{{ $formId }}"
        data-confirm-title="Delete interview sheet?"
        data-confirm-message="{{ $confirmMessage }}"
        data-confirm-label="Delete sheet"
        data-confirm-variant="danger"
    >
        Delete
    </button>
@endif
