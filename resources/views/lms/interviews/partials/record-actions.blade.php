@php
    $enquiry = $enquiry ?? null;
    $returnTo = $returnTo ?? 'interviews';
    $sessionUrl = $sessionUrl ?? null;
    $interviewSessionId = $interviewSessionId ?? null;
    $entry = $entry ?? null;
    $session = $session ?? null;
    $printUrl = $printUrl ?? ($interviewSessionId ? route('interviews.print', $interviewSessionId) : null);
    $useDropdown = $compact ?? false;
    $showRemoveFromSheet = $entry !== null && $session !== null;
    $editQuery = array_filter([
        'return' => $returnTo === 'interviews' ? 'interviews' : null,
        'session_id' => $interviewSessionId,
    ]);
    $showAdmit = $enquiry?->isRecommendedForAdmission() || $enquiry?->convertedStudent;
@endphp

@if ($enquiry)
    @if ($useDropdown)
        <x-lms.actions-dropdown
            :iconOnly="true"
            :menuId="'interview-entry-'.$enquiry->id"
            exclusiveGroup="interview-record-actions"
            :label="'Actions for '.$enquiry->child_name"
        >
            <a
                href="{{ route('enquiries.edit', array_merge(['enquiry' => $enquiry], $editQuery)) }}"
                role="menuitem"
                class="lms-assignment-menu-item whitespace-nowrap"
            >
                <x-icons name="cog" class="h-4 w-4 shrink-0 text-ink-muted" aria-hidden="true" />
                <span>Edit</span>
            </a>
            @if ($sessionUrl !== null)
                <a href="{{ $sessionUrl }}" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                    <x-icons name="eye" class="h-4 w-4 shrink-0 text-sky-600" aria-hidden="true" />
                    <span>Open</span>
                </a>
            @endif
            @if ($printUrl !== null)
                <a href="{{ $printUrl }}" target="_blank" rel="noopener noreferrer" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                    <x-icons name="printer" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                    <span>Print</span>
                </a>
            @endif
            @if ($enquiry->isRecommendedForAdmission())
                <a
                    href="{{ route('students.create', array_filter([
                        'enquiry_id' => $enquiry->id,
                        'return' => $returnTo === 'interviews' ? 'interviews' : null,
                        'full_name' => $enquiry->child_name,
                        'father_name' => $enquiry->father_name,
                        'email' => $enquiry->email,
                        'student_mobile' => $enquiry->mobile,
                    ])) }}"
                    role="menuitem"
                    class="lms-assignment-menu-item whitespace-nowrap"
                >
                    <x-icons name="user-plus" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                    <span>Admit</span>
                </a>
            @elseif ($enquiry->convertedStudent)
                <a href="{{ route('students.show', $enquiry->convertedStudent) }}" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                    <x-icons name="users" class="h-4 w-4 shrink-0 text-ink-muted" aria-hidden="true" />
                    <span>Profile</span>
                </a>
            @endif
            @if ($showRemoveFromSheet)
                @include('lms.interviews.partials.remove-from-sheet-trigger', [
                    'entry' => $entry,
                ])
            @endif
        </x-lms.actions-dropdown>
    @else
        <div class="flex flex-wrap items-center justify-end gap-x-2 gap-y-1 text-sm">
            <a href="{{ route('enquiries.edit', array_merge(['enquiry' => $enquiry], $editQuery)) }}" class="font-semibold text-ink-muted hover:text-ink">Edit</a>
            @if ($showAdmit)
                <span class="text-ink-muted">·</span>
                @include('lms.enquiries.partials.admit-applicant-link', [
                    'enquiry' => $enquiry,
                    'returnTo' => $returnTo,
                ])
            @endif

            @if ($sessionUrl !== null)
                <span class="text-ink-muted">·</span>
                <a href="{{ $sessionUrl }}" class="font-semibold text-accent hover:text-accent-hover">Open</a>
            @endif
            @if ($printUrl !== null)
                <span class="text-ink-muted">·</span>
                <a href="{{ $printUrl }}" target="_blank" class="font-semibold text-ink-muted hover:text-ink">Print</a>
            @endif
        </div>
    @endif
@endif
