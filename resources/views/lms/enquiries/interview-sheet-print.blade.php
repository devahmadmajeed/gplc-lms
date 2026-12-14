@php
    $pageMarginVerticalMm = 8;
    $pageMarginSideMm = 8;
    $pageContentPaddingSideMm = 8;
    $pageWidthMm = 297 - ($pageMarginSideMm * 2);
    $pageHeightMm = 210 - ($pageMarginVerticalMm * 2);
    $headerLogoMm = 34;
@endphp
@php
    $totals = $interviewTotals ?? \App\Support\InstituteBranding::interviewSheetTotals();
    $interHeader = \App\Support\InstituteBranding::interviewSheetColumnLabel('Inter', $totals['inter']);
    $englishIHeader = \App\Support\InstituteBranding::interviewSheetColumnLabel('English-I', $totals['english_i']);
    $englishIiHeader = \App\Support\InstituteBranding::interviewSheetColumnLabel('English-II', $totals['english_ii']);
    $latHeader = \App\Support\InstituteBranding::interviewSheetColumnLabel('LAT', $totals['lat']);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Interview sheets') }}</title>
    @include('partials.poppins-font')
    <style>
        @page {
            size: A4 landscape;
            margin: {{ $pageMarginVerticalMm }}mm {{ $pageMarginSideMm }}mm;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
        }

        .sheet-toolbar {
            width: min(100%, {{ $pageWidthMm }}mm);
            margin: 10px auto 12px;
            padding: 0 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: flex-end;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }

        .sheet-toolbar button,
        .sheet-toolbar a {
            font-size: 12px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #fff;
            text-decoration: none;
            color: #0f172a;
            font-weight: 600;
            cursor: pointer;
        }

        .sheet-toolbar .primary {
            background: #1e3a8a;
            border-color: #1e3a8a;
            color: #fff;
        }

        .sheet-viewport {
            width: 100%;
            padding: 0 20px 24px;
            display: flex;
            justify-content: center;
        }

        .sheet-page {
            width: {{ $pageWidthMm }}mm;
            min-height: {{ $pageHeightMm }}mm;
            margin: 0 auto;
            padding: 0 {{ $pageContentPaddingSideMm }}mm {{ $pageContentPaddingSideMm }}mm;
            background: #fff;
            box-shadow: 0 2px 12px rgb(15 23 42 / 0.12);
            flex: 0 0 auto;
        }

        .sheet-header {
            display: grid;
            grid-template-columns: {{ $headerLogoMm }}mm 1fr {{ $headerLogoMm }}mm;
            align-items: center;
            width: 100%;
            margin-bottom: 2mm;
        }

        .sheet-header__logo {
            width: {{ $headerLogoMm }}mm;
            min-height: {{ $headerLogoMm }}mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sheet-header__logo--right { justify-self: end; }

        .sheet-header__logo img {
            max-width: 100%;
            max-height: {{ $headerLogoMm }}mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        .sheet-header__text {
            grid-column: 2;
            text-align: center;
            padding: 0 2mm;
        }

        .sheet-header__text .institute {
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 38px;
            font-weight: 700;
            line-height: 1.1;
        }

        .sheet-header__text .sheet-title {
            margin: 1.5mm 0 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 22px;
            font-weight: 600;
        }

        .sheet-date {
            margin: 0 0 3mm;
            text-align: left;
            font-family: 'Times New Roman', Times, serif;
            font-size: 14pt;
            font-weight: 600;
        }

        table.interview {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
        }

        table.interview th,
        table.interview td {
            border: 1px solid #0f172a;
            padding: 2mm 1.5mm;
            vertical-align: middle;
            line-height: 1.25;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            font-weight: 400;
        }

        table.interview thead th {
            font-weight: 700;
            text-align: center;
            background: #dbeafe;
        }

        table.interview td {
            text-align: center;
        }

        table.interview td.name,
        table.interview td.occupation,
        table.interview td.comments {
            text-align: left;
        }

        table.interview td.name {
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }

        table.interview td.comments {
            min-height: 10mm;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }

        table.interview tbody tr {
            height: 10mm;
        }

        .col-sno { width: 5%; }
        .col-name { width: 22%; }
        .col-marks { width: 6%; }
        .col-lat { width: 6%; }
        .col-occupation { width: 14%; }
        .col-comments { width: 23%; }

        @media print {
            html, body { background: #fff; }
            .sheet-toolbar { display: none !important; }
            .sheet-viewport { padding: 0; overflow: visible; }
            .sheet-page { margin: 0; box-shadow: none; min-height: auto; }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="sheet-toolbar">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        @if (! empty($session))
            <a href="{{ route('interviews.show', $session) }}">← Back to interview session</a>
        @else
            <a href="{{ route('enquiries.index') }}">← Back to enquiries</a>
        @endif
    </div>

    <div class="sheet-viewport">
        <section class="sheet-page">
            <header class="sheet-header">
                <div class="sheet-header__logo">
                    @if (! empty($logoLeftDataUrl))
                        <img src="{{ $logoLeftDataUrl }}" alt="">
                    @endif
                </div>
                <div class="sheet-header__text">
                    <p class="institute">{{ $instituteName }}</p>
                    <p class="sheet-title">Interview Sheet</p>
                </div>
                <div class="sheet-header__logo sheet-header__logo--right">
                    @if (! empty($logoRightDataUrl))
                        <img src="{{ $logoRightDataUrl }}" alt="">
                    @endif
                </div>
            </header>

            @if (! empty($interviewedOn))
                <p class="sheet-date">Date: {{ \App\Support\LmsDate::format($interviewedOn) }}</p>
            @endif

            <table class="interview">
                <thead>
                    <tr>
                        <th class="col-sno">Sr. No.</th>
                        <th class="col-name">Student name</th>
                        <th class="col-marks">{{ $interHeader }}</th>
                        <th class="col-marks">{{ $englishIiHeader }}</th>
                        <th class="col-marks">{{ $englishIHeader }}</th>
                        <th class="col-lat">{{ $latHeader }}</th>
                        <th class="col-occupation">Father occupation</th>
                        <th class="col-comments">Comments</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (($entries ?? collect()) as $entry)
                        <tr>
                            <td>{{ $entry->sort_order }}</td>
                            <td class="name">{{ $entry->enquiry?->child_name ?? '' }}</td>
                            <td>{{ $entry->inter_marks ?? '' }}</td>
                            <td>{{ $entry->english_ii_marks ?? '' }}</td>
                            <td>{{ $entry->english_i_marks ?? '' }}</td>
                            <td>{{ $entry->lat_marks ?? '' }}</td>
                            <td class="occupation">{{ $entry->fatherOccupationDisplay() }}</td>
                            <td class="comments">{{ $entry->commentDisplay() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
</body>
</html>
