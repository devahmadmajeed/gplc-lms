@php
    $pageMarginVerticalMm = 10;
    $pageMarginSideMm = 12;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $headerBlockMm = 24;
    $rollColMm = 28;
    $nameColMm = 70;
    $markColMm = 28;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Sessional Summary — '.$subject->name) }}</title>
    <style>
        @page { size: A4 portrait; margin: {{ $pageMarginVerticalMm }}mm {{ $pageMarginSideMm }}mm; }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .no-print {
            max-width: {{ $pageWidthMm }}mm;
            margin: 10px auto 12px;
            padding: 0 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .no-print button, .no-print a {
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
        .no-print .primary { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
        .sheet-page {
            width: {{ $pageWidthMm }}mm;
            margin: 0 auto 12px;
            padding: 0;
            background: #fff;
            box-shadow: 0 2px 12px rgb(15 23 42 / 0.12);
        }
        .sheet-header {
            display: grid;
            grid-template-columns: {{ $headerBlockMm }}mm 1fr {{ $headerBlockMm }}mm;
            align-items: center;
            width: 100%;
            margin-bottom: 4mm;
        }
        .sheet-header__logo {
            width: {{ $headerBlockMm }}mm;
            min-height: {{ $headerBlockMm }}mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sheet-header__logo--right { justify-self: end; }
        .sheet-header__logo img {
            max-width: 100%;
            max-height: {{ $headerBlockMm }}mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .sheet-header__text {
            grid-column: 2;
            text-align: center;
            padding: 0 2mm;
            min-width: 0;
            overflow: hidden;
        }
        .sheet-header__text .institute,
        .sheet-header__text .report-title {
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sheet-header__text .institute { font-size: 22px; font-weight: 700; line-height: 1.05; }
        .sheet-header__text .report-title { margin-top: 1.5mm; font-size: 15px; font-weight: 400; }
        .section-details {
            margin-bottom: 4mm;
            padding: 2mm 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
            line-height: 1.45;
        }
        .section-details p { margin: 0 0 0.8mm; }
        .section-details strong { display: inline-block; min-width: 24mm; font-weight: 700; }
        .note {
            margin: 0 0 3mm;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            color: #334155;
        }
        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
        }
        table.report th, table.report td {
            border: 1px solid #0f172a;
            padding: 2mm 2mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }
        table.report thead th {
            background: #dbeafe;
            font-weight: 700;
            white-space: nowrap;
        }
        table.report .c-roll { white-space: nowrap; font-weight: 600; }
        table.report .c-name {
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding-left: 2.5mm;
        }
        table.report .c-mark {
            font-variant-numeric: tabular-nums;
            font-weight: 500;
        }
        table.report .c-total {
            font-variant-numeric: tabular-nums;
            font-weight: 700;
        }
        table.report tbody tr { page-break-inside: avoid; }
        @media print {
            html, body { background: #fff; }
            .sheet-page { box-shadow: none; margin: 0; width: auto; }
            .no-print { display: none !important; }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ staff_route('marksheets.index', array_filter([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
        ])) }}">← Back to marksheet</a>
    </div>

    <div class="sheet-page">
        <div class="sheet-header">
            <div class="sheet-header__logo">
                @if ($logoLeftDataUrl)
                    <img src="{{ $logoLeftDataUrl }}" alt="">
                @endif
            </div>
            <div class="sheet-header__text">
                <p class="institute">{{ $instituteName }}</p>
                <p class="report-title">Sessional &amp; Mid Term Summary</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if ($logoRightDataUrl)
                    <img src="{{ $logoRightDataUrl }}" alt="">
                @endif
            </div>
        </div>

        <div class="section-details">
            <p><strong>Class:</strong> {{ $batch->displayLabel() }}</p>
            <p><strong>Subject:</strong> {{ $subject->name }}</p>
            @if (($teacherNamesLabel ?? '') !== '')
                <p><strong>Teacher:</strong> {{ $teacherNamesLabel }}</p>
            @endif
            <p><strong>Period:</strong> {{ $periodLabel }}</p>
        </div>

        <p class="note">
            Sessional marks = Assignments + Quizzes + Presentation + Attendance
            (max {{ rtrim(rtrim(number_format($sessionalSubtotalWeight ?? 10, 1), '0'), '.') }}).
            Mid Term max {{ rtrim(rtrim(number_format($midTermComponent['weight'], 1), '0'), '.') }}.
            Total max {{ rtrim(rtrim(number_format($sessionalTotalWeight ?? 30, 1), '0'), '.') }}.
        </p>

        <table class="report">
            <colgroup>
                <col style="width: {{ $rollColMm }}mm">
                <col style="width: {{ $nameColMm }}mm">
                <col style="width: {{ $markColMm }}mm">
                <col style="width: {{ $markColMm }}mm">
                <col style="width: {{ $markColMm }}mm">
            </colgroup>
            <thead>
                <tr>
                    <th class="c-roll">Roll No.</th>
                    <th class="c-name">Student Name</th>
                    <th>Sessional Marks</th>
                    <th>Mid Term Marks</th>
                    <th class="c-total">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="c-roll">{{ $row['roll'] }}</td>
                        <td class="c-name">{{ $row['name'] }}</td>
                        <td class="c-mark">
                            {{ \App\Support\SessionalMarksheetWeights::formatPercent($row['subtotal'] ?? null, false) }}
                        </td>
                        <td class="c-mark">
                            @if (! empty($row['cells']['mid_term_absent']))
                                A
                            @else
                                {{ \App\Support\SessionalMarksheetWeights::formatPercent($row['cells']['mid_term'] ?? null, false) }}
                            @endif
                        </td>
                        <td class="c-total">
                            {{ \App\Support\SessionalMarksheetWeights::formatPercent($row['total'], false) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No students in this section.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
