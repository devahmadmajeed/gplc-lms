@php
    $enquiry = $enquiry ?? null;
    $returnTo = $returnTo ?? null;
@endphp

@if ($enquiry?->isRecommendedForAdmission())
    <a
        href="{{ route('students.create', array_filter([
            'enquiry_id' => $enquiry->id,
            'return' => $returnTo === 'interviews' ? 'interviews' : null,
            'full_name' => $enquiry->child_name,
            'father_name' => $enquiry->father_name,
            'email' => $enquiry->email,
            'student_mobile' => $enquiry->mobile,
        ])) }}"
        class="font-semibold text-accent hover:text-accent-hover"
    >Admit</a>
@elseif ($enquiry?->convertedStudent)
    <a href="{{ route('students.show', $enquiry->convertedStudent) }}" class="text-xs font-semibold text-ink-muted hover:text-ink">Profile</a>
@endif
