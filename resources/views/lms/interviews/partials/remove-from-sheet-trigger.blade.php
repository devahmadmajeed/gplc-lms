@props([
    'entry',
])
@php
    $formId = 'remove-interview-entry-'.$entry->id;
    $applicantName = $entry->enquiry?->child_name ?? 'this applicant';
@endphp

<button
    type="button"
    role="menuitem"
    class="js-lms-confirm-open lms-assignment-menu-item whitespace-nowrap text-red-700"
    data-confirm-form="{{ $formId }}"
    data-confirm-title="Remove from sheet?"
    data-confirm-message="{{ $applicantName }} will return to the start session list on the interviews page."
    data-confirm-label="Remove from sheet"
    data-confirm-variant="danger"
>
    <x-icons name="x-mark" class="h-4 w-4 shrink-0 text-red-600" aria-hidden="true" />
    <span>Remove from sheet</span>
</button>
