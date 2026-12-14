@php
    $subjects = $report['subjects'];
    $sheet = $report['sheet'] ?? ['entries' => []];

    $pageMarginVerticalMm = 8;
    $pageMarginSideMm = 8;
    $footerSpaceMm = 8;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $headerBlockMm = 24;
    $tableHeadMm = 6;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Student Attendance — '.$report['student']->full_name) }}</title>
    <style>
        @page {
            size: A4 portrait;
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

        .no-print {
            max-width: {{ $pageWidthMm }}mm;
            margin: 10px auto 12px;
            padding: 0 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .no-print button,
        .no-print a {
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

        .no-print .primary {
            background: #1e3a8a;
            border-color: #1e3a8a;
            color: #fff;
        }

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
            margin-bottom: 3mm;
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
        }

        .sheet-header__text .institute {
            margin: 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 26px;
            font-weight: 700;
            line-height: 1.05;
        }

        .sheet-header__text .report-title {
            margin: 1mm 0 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 18px;
            font-weight: 400;
            line-height: 1.15;
        }

        .student-details {
            margin-bottom: 3mm;
            padding: 2mm 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12px;
            line-height: 1.45;
        }

        .student-details p {
            margin: 0 0 0.8mm;
        }

        .student-details strong {
            display: inline-block;
            min-width: 28mm;
            font-weight: 700;
        }

        .section-title {
            margin: 0 0 2mm;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        table.student-report-sheet-print,
        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
            margin-bottom: {{ $footerSpaceMm }}mm;
        }

        table.student-report-sheet-print th,
        table.student-report-sheet-print td,
        table.report th,
        table.report td {
            border: 1px solid #0f172a;
            padding: 1mm 1.2mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
        }

        table.student-report-sheet-print thead th,
        table.report thead th {
            background: #dbeafe;
            font-weight: 700;
            height: {{ $tableHeadMm }}mm;
        }

        table.student-report-sheet-print .c-date {
            width: 24mm;
            text-align: left;
        }

        table.student-report-sheet-print .c-subject,
        table.report .c-name {
            text-align: left;
            font-weight: 700;
            white-space: normal;
        }

        table.student-report-sheet-print .c-status {
            width: 18mm;
        }

        table.report .c-total,
        table.report .c-percent {
            font-weight: 700;
            white-space: nowrap;
        }

        .mark {
            display: inline-block;
            font-weight: 700;
        }

        .mark--p { color: #065f46; }
        .mark--a { color: #991b1b; }
        .mark--l { color: #92400e; }
        .mark--empty { color: #94a3b8; }

        .legend {
            margin: 0 0 3mm;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
        }

        @media print {
            html, body { background: #fff; }
            .no-print { display: none !important; }
            .sheet-page { margin: 0; box-shadow: none; }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ staff_route('attendance.report.student', array_filter([
            'batch_id' => $report['batch']->id,
            'student_id' => $report['student']->id,
            'preset' => request('preset'),
            'date' => request('date'),
            'from' => request('from'),
            'to' => request('to'),
        ])) }}">← Back</a>
    </div>

    <section class="sheet-page">
        <header class="sheet-header">
            <div class="sheet-header__logo sheet-header__logo--left">
                @if (! empty($logoLeftDataUrl))
                    <img src="{{ $logoLeftDataUrl }}" alt="">
                @endif
            </div>
            <div class="sheet-header__text">
                <p class="institute">{{ $instituteName }}</p>
                <p class="report-title">Student Attendance Sheet</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if (! empty($logoRightDataUrl))
                    <img src="{{ $logoRightDataUrl }}" alt="">
                @endif
            </div>
        </header>

        <div class="student-details">
            <p><strong>Student name:</strong> {{ $report['student']->full_name }}</p>
            <p><strong>Roll no:</strong> {{ $report['roll'] }}</p>
            <p><strong>Class / section:</strong> {{ $report['batch']->displayLabel() }}</p>
            @if (filled($report['student']->father_name))
                <p><strong>Father name:</strong> {{ $report['student']->father_name }}</p>
            @endif
            <p><strong>Period:</strong> {{ $report['periodLabel'] }}@if ($presetLabel !== $report['periodLabel']) ({{ $presetLabel }})@endif</p>
            @if ($report['batch']->semester_starts_on && $report['batch']->semester_ends_on)
                <p><strong>Semester dates:</strong> @date($report['batch']->semester_starts_on) – @date($report['batch']->semester_ends_on)</p>
            @endif
        </div>

        <p class="section-title">Attendance sheet</p>
        <p class="legend">P = Present · A = Absent · L = Leave</p>
        @include('lms.attendance.partials.student-report-sheet-grid', [
            'sheet' => $sheet,
            'variant' => 'print',
        ])

        <p class="section-title">Subject summary</p>
        <table class="report">
            <thead>
                <tr>
                    <th class="c-name">Subject</th>
                    <th class="c-total">Attended / total</th>
                    <th class="c-percent">Percentage</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($subjects as $subject)
                    <tr>
                        <td class="c-name">{{ $subject['name'] }}</td>
                        <td class="c-total">{{ $subject['cell'] }}</td>
                        <td class="c-percent">
                            {{ $subject['percentage'] !== null ? number_format($subject['percentage'], 1).'%' : '—' }}
                        </td>
                    </tr>
                @endforeach
                @if ($subjects !== [])
                    <tr>
                        <td class="c-name">All subjects</td>
                        <td class="c-total">{{ $report['totals']['attended'] }}/{{ $report['totals']['total'] }}</td>
                        <td class="c-percent">{{ $report['totals']['cell'] }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </section>
</body>
</html>
