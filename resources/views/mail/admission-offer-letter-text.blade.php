Offer of Admission

Dear {{ $letter['applicantName'] }},

Please find attached your offer letter for the {{ $letter['programmeName'] }} programme at {{ $letter['collegeName'] }}.

Offer reference: {{ $letter['applicantId'] }}
Programme start date: {{ $letter['startDate'] }}
Last date of payment: {{ $letter['paymentDueOn']->format('j F Y') }}

If you have any questions, contact the Admissions Office on {{ $letter['admissionsPhone'] }} or at {{ $letter['admissionsEmail'] }}.

Thanks,
{{ $letter['collegeName'] }}
