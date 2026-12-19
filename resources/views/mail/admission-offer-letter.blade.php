@php
    $backgroundUrl = $backgroundUrl ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offer of Admission</title>
</head>
<body style="margin:0;padding:0;background-color:#f6f3ee;font-family:Georgia,'Times New Roman',serif;color:#1f2933;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" @if (filled($backgroundUrl)) background="{{ $backgroundUrl }}" @endif style="background-color:#f6f3ee;@if (filled($backgroundUrl)) background-image:url('{{ $backgroundUrl }}');background-repeat:no-repeat;background-position:center center;background-size:cover;@endif">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="570" cellpadding="0" cellspacing="0" style="width:570px;max-width:100%;background-color:#ffffff;border:1px solid #e6e1d8;">
                    <tr>
                        <td style="padding:32px 28px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.55;color:#1f2933;">
                            <p style="margin:0 0 16px;font-size:22px;font-weight:700;color:#8f1d2c;">Offer of Admission</p>
                            <p style="margin:0 0 16px;">Dear {{ $letter['applicantName'] }},</p>
                            <p style="margin:0 0 16px;">Please find attached your offer letter for the {{ $letter['programmeName'] }} programme at {{ $letter['collegeName'] }}.</p>
                            <p style="margin:0 0 16px;">
                                Offer reference: {{ $letter['applicantId'] }}<br>
                                Programme start date: {{ $letter['startDate'] }}<br>
                                Last date of payment: {{ $letter['paymentDueOn']->format('j F Y') }}
                            </p>
                            <p style="margin:0 0 16px;">If you have any questions, contact the Admissions Office on {{ $letter['admissionsPhone'] }} or at {{ $letter['admissionsEmail'] }}.</p>
                            <p style="margin:0;">Thanks,<br>{{ $letter['collegeName'] }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
