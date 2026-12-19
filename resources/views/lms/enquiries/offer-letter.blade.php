@php
    $letter = $letter ?? [];
    $pageCount = 3;
    $forPdf = (bool) ($forPdf ?? false);
    $forDompdf = (bool) ($forDompdf ?? false);
    $hideToolbar = (bool) ($hideToolbar ?? $forPdf);
    $logoSrc = $logoSrc ?? asset('images/offer-letter/logo.png');
    $signatureSrc = $signatureSrc ?? asset('images/offer-letter/signature.png');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Offer letter {{ $letter['applicantId'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: {{ $forPdf ? '#fff' : '#e2e8f0' }}; }
        body { font: 10.5pt/1.4 Calibri, Carlito, "Segoe UI", sans-serif; color: #222; }
        .a4 {
            --red: #b3121b;
            --muted: #6b6b6b;
            --rule: .5pt solid #c8c8c8;
            width: 210mm;
            min-height: 297mm;
            margin: {{ $forPdf ? '0' : '8mm auto' }};
            background: #fff;
            padding: 25pt 20mm 22.5pt;
            display: flex;
            flex-direction: column;
            overflow-wrap: anywhere;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            box-shadow: {{ $forPdf ? 'none' : '0 1px 4px rgba(15, 23, 42, 0.12)' }};
        }
        .a4 > * { flex: none; }
        .a4-body { padding-bottom: 8pt; }
        .a4 a { color: #0563c1; text-decoration: underline; }
        .letterhead, .running-header { font-size: 8pt; line-height: 1.22; color: var(--muted); }
        table.letterhead {
            width: 100%;
            margin: 0;
            border-bottom: 1.5pt solid var(--red);
        }
        table.letterhead td {
            vertical-align: middle;
            padding: 0 0 6pt;
            border: 0;
        }
        table.letterhead .logo-cell { width: 75pt; }
        table.letterhead .brand-cell { width: 210pt; }
        table.letterhead .contact-cell { text-align: right; }
        .letterhead img { width: 61.5pt; height: 61.5pt; }
        .brand { padding-left: 3pt; }
        .brand p { margin: 0; font-style: italic; }
        .brand .brand-name { font-size: 13pt; font-weight: bold; font-style: normal; color: #1f3864; }
        .brand .brand-name span, h2 span, .warning strong { color: var(--red); }
        .brand .group { font-size: 12pt; font-style: normal; font-weight: bold; color: #000; }
        .contact { text-align: right; overflow-wrap: normal; word-wrap: normal; }
        .contact strong { color: #222; }
        .running-header { border-bottom: var(--rule); padding-bottom: 4pt; margin-bottom: 25pt; }
        table.doc-footer {
            width: 100%;
            margin-top: auto;
            color: var(--muted);
            font-size: 7.5pt;
            line-height: 1.22;
        }
        table.doc-footer td {
            padding: 4pt 0 0;
            border: 0;
            border-top: var(--rule);
            vertical-align: top;
        }
        .page-no { width: 62pt; text-align: right; white-space: nowrap; }

        p { margin: 0 0 7pt; }
        .a4-body > p { text-align: justify; }
        h1 { font-size: 11pt; line-height: 1.22; margin: 3pt 0 8pt; }
        h2 { font-size: 11.5pt; line-height: 1.22; margin: 13pt 0 5pt; }
        h2:first-child { margin-top: 0; }
        h2 span { margin-right: .45em; }
        .identity { margin: 12pt 0 36pt; font-style: italic; }
        .facts { width: 280pt; font-size: 10pt; }
        .identity .k, .when { font-weight: bold; }
        .when { text-align: right; }
        table { table-layout: fixed; width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0 .5pt; }
        .kv { border-top: 1.5pt solid var(--red); line-height: 1.8; }
        .kv td { padding: 1pt 5pt 4.5pt; border-bottom: var(--rule); }
        .kv .label { width: 150pt; color: var(--muted); }
        .label { font-weight: bold; font-size: 9.5pt; }
        .fees th {
            padding: 3.5pt 5pt;
            color: var(--muted);
            font-size: 9pt;
            text-align: left;
            line-height: 1.25;
            text-transform: uppercase;
            border-bottom: 1pt solid #222;
        }
        .fees th:first-child { width: 195pt; }
        .fees th:nth-child(3) { width: 55pt; }
        .fees th:last-child { width: 70pt; }
        .fees td { padding: 1.5pt 5pt 5.5pt; border-bottom: var(--rule); font-size: 10pt; line-height: 1.8; }
        .fees .num { text-align: right; white-space: nowrap; }
        .fees .total { background: #f5f5f5; font-weight: bold; }
        .fee-note { margin-top: 5pt; color: var(--muted); font-size: 9.5pt; font-style: italic; line-height: 1.22; }

        .bank, .warning, .closing, .receipt, .sign { line-height: 1.22; }
        .bank td { padding-block: 2.7pt; }
        .reference { font-size: 10pt; font-style: italic; }
        .warning, .receipt { margin-top: 6pt; }
        ul, ol { margin: 0; padding-left: 23pt; }
        li { margin-bottom: 4.5pt; }
        sup { line-height: 0; font-size: 70%; }
        .closing { margin: 8pt 0 10pt; }
        .sign p { margin: 0; }
        .sign .sincerely { margin-bottom: 10px; }
        .signature { display: block; width: auto; height: 52pt; margin-block: -6pt -8pt; }

        .acceptance h1 { font-size: 14pt; text-align: center; margin: 0 0 3pt; }
        .acceptance h2 { color: var(--red); font-size: 10.5pt; margin-top: 12pt; }
        .acceptance h2:first-of-type { margin-top: 6pt; }
        .acceptance h2:last-of-type { color: var(--muted); margin-top: 15pt; }
        .form td { height: 32.5pt; border: .5pt solid #9a9a9a; padding: 4pt 5.5pt; line-height: 1.22; }
        .form .label { width: 170pt; background: #f5f5f5; }
        .form .amount { font-size: 9.5pt; }
        .no-print { max-width: 210mm; margin: 12px auto 0; display: flex; gap: 8px; }
        .no-print a, .no-print button { font: inherit; font-size: 12px; font-weight: 600; padding: 8px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; cursor: pointer; text-decoration: none; }
        .no-print .primary { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
        @media print {
            html, body { background: #fff; }
            .no-print { display: none; }
            .a4 {
                margin: 0;
                box-shadow: none;
            }
            .a4 + .a4 { break-before: page; }
        }
        @if ($forPdf)
        .a4 + .a4 { break-before: page; page-break-before: always; }
        @endif
        @if ($forDompdf)
        .a4 {
            width: 170mm;
            min-height: 0;
            margin: 0 20mm;
            padding: 25pt 0 22.5pt;
            display: block;
            overflow-wrap: normal;
        }
        table.letterhead { table-layout: auto; }
        table.letterhead .logo-cell { width: 100px; }
        table.letterhead .brand-cell { width: 280px; }
        table.letterhead .contact-cell { width: 260px; }
        .brand-name, .brand .group { white-space: nowrap; }
        .contact, .contact a { overflow-wrap: normal; word-wrap: normal; white-space: nowrap; font-size: 7.2pt; }
        .identity { margin: 10pt 0 18pt; }
        p { margin-bottom: 5pt; }
        h2 { margin-top: 9pt; }
        .fees td { line-height: 1.45; padding-bottom: 3pt; }
        .running-header { margin-bottom: 14pt; }
        .acceptance h2 { margin-top: 8pt; }
        .form td { height: 22pt; padding-top: 3pt; padding-bottom: 3pt; }
        table.doc-footer { margin-top: 8pt; }
        @endif
    </style>
</head>
<body @class(['dompdf' => $forDompdf])>
    @unless ($hideToolbar)
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ route('enquiries.index') }}">Back to enquiries</a>
    </div>
    @endunless

    <section class="a4">
        @include('lms.enquiries.partials.offer-letter-letterhead', ['page' => 1, 'forDompdf' => $forDompdf])
        <div class="a4-body">
            <table class="identity">
                <tr>
                    <td class="facts">
                        <div><span class="k">Applicant ID:</span> {{ $letter['applicantId'] }}</div>
                        <div><span class="k">Applicant Name:</span> {{ $letter['applicantLine'] }}</div>
                        <div><span class="k">Date of Birth:</span> {{ $letter['dateOfBirth'] }}</div>
                        <div><span class="k">CNIC No.</span> {{ $letter['cnic'] }}</div>
                    </td>
                    <td class="when">{{ $letter['offeredOn'] }}</td>
                </tr>
            </table>

            <p>{{ $letter['salutationLine'] }}</p>
            <h1 class="offer-title">OFFER OF A PLACE: {{ $letter['programmeHeading'] }}, {{ strtoupper($letter['intake']) }} INTAKE</h1>
            <p>I am delighted to inform you that, following a review of your application, we are able to make you an Unconditional offer of a place on the programme shown below. The programme is offered by {{ $letter['collegeName'] }}, and leads to a degree awarded by the {{ $letter['awardingInstitution'] }}.</p>
            <p>Please read this letter carefully. It sets out the details of your offer, your tuition fees, how to pay, and what you need to do to accept your place.</p>

            <h2><span>1.</span> Your Offer</h2>
            <table class="kv">
                <tr><td class="label">Programme</td><td><strong>{{ $letter['programmeName'] }}</strong></td></tr>
                <tr><td class="label">Awarding institution</td><td>{{ $letter['awardingInstitution'] }}</td></tr>
                <tr><td class="label">Place of study</td><td>{{ $letter['placeOfStudy'] }}</td></tr>
                <tr><td class="label">Mode</td><td>{{ $letter['mode'] }}</td></tr>
                <tr><td class="label">Intake</td><td>{{ $letter['intake'] }}</td></tr>
                <tr><td class="label">Programme start date</td><td><strong>{{ $letter['startDate'] }}</strong></td></tr>
                <tr><td class="label">Expected completion</td><td>{{ $letter['expectedCompletion'] }}</td></tr>
            </table>

            <h2><span>2.</span> Tuition Fees</h2>
            <p>The total cost of your programme is <strong>GBP 1,500</strong> (University of Wolverhampton fee) plus <strong>PKR 500,000</strong> (College tuition fee). Fees are payable in two instalments as follows:</p>
            <table class="fees">
                <thead>
                    <tr>
                        <th>Instalment</th>
                        <th>Due date</th>
                        <th class="num">GBP</th>
                        <th class="num">PKR</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($letter['fees'] as $fee)
                        <tr @class(['total' => $fee['label'] === 'Total programme fee'])>
                            <td>{{ $fee['label'] }}</td>
                            <td>{{ $fee['due'] }}</td>
                            <td class="num">{{ $fee['gbp'] }}</td>
                            <td class="num">{{ $fee['pkr'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="fee-note">The GBP fee may be paid in Pakistani Rupees at the bank’s exchange rate on the date of payment. All bank and transfer charges are the responsibility of the student.</p>
        </div>
        @include('lms.enquiries.partials.offer-letter-footer', ['page' => 1, 'pages' => $pageCount])
    </section>

    <section class="a4">
        @include('lms.enquiries.partials.offer-letter-letterhead', ['page' => 2])
        <div class="a4-body">
            <h2><span>3.</span> How to Pay</h2>
            <p>Please pay your fees by bank transfer or cash deposit into the College’s official account below. Quote your full name and offer reference with every payment.</p>
            <table class="kv bank">
                <tr><td class="label">Account title</td><td><strong>{{ $letter['bank']['title'] }}</strong></td></tr>
                <tr><td class="label">Bank</td><td>{{ $letter['bank']['name'] }}</td></tr>
                <tr><td class="label">Account number</td><td><strong>{{ $letter['bank']['account'] }}</strong></td></tr>
                <tr><td class="label">IBAN</td><td><strong>{{ $letter['bank']['iban'] }}</strong></td></tr>
                <tr><td class="label">Payment reference</td><td>{{ $letter['applicantName'] }} + <span class="reference">{{ $letter['applicantId'] }}</span></td></tr>
            </table>
            <p class="warning"><strong>Important:</strong> The College will never ask you to pay into any other account by phone, SMS or WhatsApp. If you receive such a request, please contact the Admissions Office immediately.</p>

            <h2><span>4.</span> Conditions of Your Offer</h2>
            <p>Your offer is made subject to the following:</p>
            <ul>
                <li><strong>Academic conditions (conditional offers only):</strong> Not applicable</li>
                <li><strong>Verification of documents:</strong> This offer is based on the information in your application. It may be withdrawn if any information or document is found to be false, incomplete or misleading.</li>
                <li><strong>Payment:</strong> Your place is confirmed only once the first instalment has been received.</li>
                <li><strong>Regulations:</strong> On enrolment you agree to follow the academic regulations and policies of the University of Wolverhampton and {{ $letter['collegeName'] }}.</li>
                <li><strong>Refunds:</strong> Refunds are made in line with the College’s published refund policy.</li>
            </ul>

            <h2><span>5.</span> Next Steps: Accepting Your Offer</h2>
            <p>To accept your place, please complete the steps below by <strong>{{ $letter['paymentDueOn']->format('j') }}<sup>{{ $letter['paymentDueOn']->format('S') }}</sup> of {{ $letter['paymentDueOn']->format('F Y') }}</strong>. After this date your place may be offered to another applicant.</p>
            <ol>
                <li>Sign and return the Offer Acceptance Form attached to this letter.</li>
                <li>Pay the first instalment of GBP 1,500 and PKR 275,000 into the account shown in Section 3.</li>
                <li>Email the signed form and your proof of payment to <a href="mailto:{{ $letter['admissionsEmail'] }}">{{ $letter['admissionsEmail'] }}</a></li>
                <li>Attend enrolment with your original academic certificates and transcripts, CNIC or passport, and two passport-size photographs.</li>
            </ol>
            <p class="receipt">Once we have received your payment, we will issue your official fee receipt and confirm your enrolment and induction details.</p>
            <p class="closing">Congratulations once again on your offer. We look forward to welcoming you to {{ $letter['collegeName'] }} in {{ $letter['intake'] }}. If you have any questions, please contact the Admissions Office on <strong>{{ $letter['admissionsPhone'] }}</strong> or at <a href="mailto:{{ $letter['admissionsEmail'] }}">{{ $letter['admissionsEmail'] }}</a></p>

            <div class="sign">
                <p class="sincerely">Yours sincerely,</p>
                <img class="signature" src="{{ $signatureSrc }}" alt="">
                <p><strong>{{ $letter['signatoryName'] }}</strong><br><em>Head of Admissions</em></p>
            </div>
        </div>
        @include('lms.enquiries.partials.offer-letter-footer', ['page' => 2, 'pages' => $pageCount])
    </section>

    <section class="a4">
        @include('lms.enquiries.partials.offer-letter-letterhead', ['page' => 3])
        <div class="a4-body acceptance">
            <h1>OFFER ACCEPTANCE FORM</h1>
            <p>Please complete, sign and return this form with your proof of payment to <a href="mailto:{{ $letter['admissionsEmail'] }}">{{ $letter['admissionsEmail'] }}</a></p>

            <h2>Section A: Student Details</h2>
            <table class="form">
                <tr><td class="label">Full name (as on CNIC / passport)</td><td class="value">{{ $letter['applicantName'] }}</td></tr>
                <tr><td class="label">Father's name</td><td class="value">{{ $letter['fatherName'] }}</td></tr>
                <tr><td class="label">CNIC / Passport number</td><td class="value">{{ $letter['cnic'] }}</td></tr>
                <tr><td class="label">Offer reference</td><td class="reference">{{ $letter['applicantId'] }}</td></tr>
                <tr><td class="label">Email address</td><td class="value">{{ $letter['email'] }}</td></tr>
                <tr><td class="label">Mobile number</td><td class="value">{{ $letter['mobile'] }}</td></tr>
            </table>

            <h2>Section B: Payment Details</h2>
            <table class="form">
                <tr><td class="label">First instalment paid</td><td class="amount">GBP 1,500 + PKR 275,000</td></tr>
                <tr><td class="label">Date of payment</td><td class="value"></td></tr>
                <tr><td class="label">Transaction ID / deposit slip no.</td><td class="value"></td></tr>
            </table>

            <h2>Section C: Declaration</h2>
            <p>I accept the offer of a place on the {{ $letter['programmeName'] }} programme, awarded by the University of Wolverhampton, starting on {{ $letter['startDate'] }}. I confirm that the information I have provided is true and complete. I agree to pay the fees according to the payment schedule and to follow the conditions set out in my offer letter.</p>
            <table class="form">
                <tr><td class="label">Student signature</td><td class="value"></td></tr>
                <tr><td class="label">Date</td><td class="value"></td></tr>
            </table>

            <h2>For Office Use Only</h2>
            <table class="form">
                <tr><td class="label">Payment verified by</td><td class="value"></td></tr>
                <tr><td class="label">Fee receipt number</td><td class="value"></td></tr>
                <tr><td class="label">Student ID issued</td><td class="value"></td></tr>
            </table>
        </div>
        @include('lms.enquiries.partials.offer-letter-footer', ['page' => 3, 'pages' => $pageCount])
    </section>
</body>
</html>
