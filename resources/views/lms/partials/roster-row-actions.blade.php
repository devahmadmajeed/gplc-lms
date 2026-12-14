@props([
    'feedbackUrl' => null,
    'feedbackPostUrl' => null,
    'studentName' => '',
    'reassignAction' => null,
    'reassignUntil' => '',
])
<div class="flex justify-end">
    <x-lms.actions-dropdown :iconOnly="true" label="Student actions">
        @if ($feedbackUrl && $feedbackPostUrl)
            <x-lms.feedback-button
                variant="menu"
                class="js-feedback-open"
                data-url="{{ $feedbackUrl }}"
                data-post-url="{{ $feedbackPostUrl }}"
                data-student="{{ $studentName }}"
            />
        @endif
        @if ($reassignAction)
            <button
                type="button"
                role="menuitem"
                class="lms-assignment-menu-item js-roster-reassign-open"
                data-action="{{ $reassignAction }}"
                data-until="{{ $reassignUntil }}"
                data-student="{{ $studentName }}"
            >
                Allow resubmit
            </button>
        @endif
    </x-lms.actions-dropdown>
</div>
