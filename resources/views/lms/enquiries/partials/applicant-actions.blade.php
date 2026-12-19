@php
    $enquiry = $enquiry ?? null;
    $returnTo = $returnTo ?? null;
    $editQuery = $returnTo === 'interviews' ? ['return' => 'interviews'] : [];
@endphp

@if ($enquiry)
    <button
        type="button"
        class="font-semibold text-accent hover:text-accent-hover"
        data-enquiry-id="{{ $enquiry->id }}"
        data-applicant-name="{{ $enquiry->child_name }}"
        data-date-of-birth="{{ $enquiry->date_of_birth?->format('d/m/Y') ?? '' }}"
        data-applicant-email="{{ $enquiry->email }}"
        data-application-number="{{ $enquiry->application_number }}"
        onclick="window.dispatchEvent(new CustomEvent('open-offer-letter', { detail: { id: this.dataset.enquiryId, name: this.dataset.applicantName, dob: this.dataset.dateOfBirth, email: this.dataset.applicantEmail, applicationNumber: this.dataset.applicationNumber } }))"
    >Offer letter</button>
    <span class="mx-1 text-ink-muted">·</span>
    <a href="{{ route('enquiries.edit', array_merge(['enquiry' => $enquiry], $editQuery)) }}" class="font-semibold text-ink-muted hover:text-ink">Edit</a>
    @if ($enquiry->isRecommendedForAdmission())
        <span class="mx-1 text-ink-muted">·</span>
        @include('lms.enquiries.partials.admit-applicant-link', ['enquiry' => $enquiry, 'returnTo' => $returnTo])
    @endif
    @if ($enquiry->convertedStudent && ! $enquiry->isRecommendedForAdmission())
        <span class="mx-1 text-ink-muted">·</span>
        <a href="{{ route('students.show', $enquiry->convertedStudent) }}" class="text-xs font-semibold text-ink-muted hover:text-ink">Profile</a>
    @endif
    <span class="mx-1 text-ink-muted">·</span>
    <form method="post" action="{{ route('enquiries.destroy', $enquiry) }}" class="inline" onsubmit="return confirm('Remove this applicant?');">
        @csrf
        @method('DELETE')
        @if ($returnTo === 'interviews')
            <input type="hidden" name="_return" value="interviews">
        @endif
        <button type="submit" class="text-xs font-semibold text-red-700 hover:text-red-900">Delete</button>
    </form>
@endif
