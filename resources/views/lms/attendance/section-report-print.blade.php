@php
    $subjects = $report['subjects'];
    $students = $report['students'];
    $subjectCount = count($subjects);

    $pageMarginTopMm = 8;
    $pageMarginBottomMm = 8;
    // Less left, more right so the table border isn't clipped when printing.
    $pageMarginLeftMm = 5;
    $pageMarginRightMm = 12;
    $footerSpaceMm = 6;
    // A4 landscape: 297mm wide × 210mm tall
    $pageWidthMm = 297 - $pageMarginLeftMm - $pageMarginRightMm;
    $pageHeightMm = 210 - $pageMarginTopMm - $pageMarginBottomMm;

    $headerBlockMm = 30;
    $detailsBlockMm = 16;
    $tableHeadMm = 7;
    $longestRoll = 'Roll';
    foreach ($students as $row) {
        $roll = (string) ($row['roll'] ?? '');
        if (mb_strlen($roll) > mb_strlen($longestRoll)) {
            $longestRoll = $roll;
        }
    }
    $rollColMm = max(22, min(30, (int) ceil(mb_strlen($longestRoll) * 2.2 + 4)));
    $nameColMm = 40;
    $ratioColMm = 18;
    $percentColMm = 16;
    $summaryColsMm = $ratioColMm + $percentColMm;
    // Leave a small safety gap so the last column border isn't cut off.
    $tableSafetyMm = 1.5;
    $subjectBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm - $summaryColsMm - $tableSafetyMm);
    $subjectColMm = $subjectCount > 0
        ? floor(($subjectBudgetMm / $subjectCount) * 100) / 100
        : 20;
    // Keep subject headers readable; shrink name if many subjects.
    if ($subjectCount > 0 && $subjectColMm < 18) {
        $nameColMm = max(28, $nameColMm - (($subjectCount - 6) * 1.5));
        $subjectBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm - $summaryColsMm - $tableSafetyMm);
        $subjectColMm = floor(($subjectBudgetMm / $subjectCount) * 100) / 100;
    }
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Section Attendance — '.$report['batch']->displayLabel()) }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: {{ $pageMarginTopMm }}mm {{ $pageMarginRightMm }}mm {{ $pageMarginBottomMm }}mm {{ $pageMarginLeftMm }}mm;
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
            max-width: 100%;
            min-height: {{ $pageHeightMm }}mm;
            margin: 0 auto 12px;
            padding: 0;
            background: #fff;
            box-shadow: 0 2px 12px rgb(15 23 42 / 0.12);
            overflow: visible;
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
            padding: 0 3mm;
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

        .sheet-header__text .institute {
            font-size: 32px;
            font-weight: 700;
            line-height: 1.08;
        }

        .sheet-header__text .report-title {
            margin-top: 1.5mm;
            font-size: 22px;
            font-weight: 400;
            line-height: 1.2;
        }

        .section-details {
            margin-bottom: 3mm;
            padding: 2mm 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 15px;
            line-height: 1.45;
        }

        .section-details p {
            margin: 0 0 1mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .section-details strong {
            display: inline-block;
            min-width: 34mm;
            font-weight: 700;
            font-size: 15px;
        }

        table.report {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
            margin-bottom: {{ $footerSpaceMm }}mm;
        }

        table.report th,
        table.report td {
            border: 1px solid #0f172a;
            padding: 1mm 1.2mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
            overflow: hidden;
        }

        table.report thead th {
            background: #dbeafe;
            font-weight: 700;
            height: {{ $tableHeadMm }}mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 8.5pt;
        }

        table.report thead th.c-roll,
        table.report .c-roll {
            overflow: visible;
            text-overflow: clip;
        }

        table.report .c-roll {
            white-space: nowrap;
            font-weight: 700;
            padding-left: 1.2mm;
            padding-right: 1.2mm;
        }

        table.report .c-name {
            text-align: left;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        table.report .c-summary {
            font-weight: 700;
            white-space: nowrap;
        }

        table.report tbody tr {
            page-break-inside: avoid;
        }

        @media print {
            html, body {
                background: #fff;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .sheet-page {
                margin: 0;
                width: 100%;
                max-width: 100%;
                box-shadow: none;
                overflow: visible;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            table.report {
                width: 100%;
                max-width: 100%;
            }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ staff_route('attendance.report.student', array_filter([
            'batch_id' => $report['batch']->id,
            'preset' => request('preset'),
            'date' => request('date'),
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
                <p class="institute" title="{{ $instituteName }}">{{ $instituteName }}</p>
                <p class="report-title">Attendance Summary</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if (! empty($logoRightDataUrl))
                    <img src="{{ $logoRightDataUrl }}" alt="">
                @endif
            </div>
        </header>

        <div class="section-details">
            <p title="{{ $report['batch']->displayLabel() }}"><strong>Class / section:</strong> {{ $report['batch']->displayLabel() }}</p>
            <p><strong>Period:</strong> {{ $report['periodLabel'] }}@if ($presetLabel !== $report['periodLabel']) ({{ $presetLabel }})@endif</p>
            <p><strong>Students:</strong> {{ count($students) }}</p>
        </div>

        <table class="report">
            <colgroup>
                <col style="width: {{ $rollColMm }}mm">
                <col style="width: {{ $nameColMm }}mm">
                @foreach ($subjects as $subject)
                    <col style="width: {{ number_format($subjectColMm, 2, '.', '') }}mm">
                @endforeach
                <col style="width: {{ $ratioColMm }}mm">
                <col style="width: {{ $percentColMm }}mm">
            </colgroup>
            <thead>
                <tr>
                    <th class="c-roll">Roll</th>
                    <th class="c-name">Student name</th>
                    @foreach ($subjects as $subject)
                        <th title="{{ $subject['name'] }}">{{ $subject['name'] }}</th>
                    @endforeach
                    <th class="c-summary">Total Ratio</th>
                    <th class="c-summary">Total %</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $row)
                    <tr>
                        <td class="c-roll">{{ $row['roll'] }}</td>
                        <td class="c-name" title="{{ $row['name'] }}">{{ $row['name'] }}</td>
                        @foreach ($row['subjects'] as $subjectCell)
                            <td>{{ $subjectCell['cell'] }}</td>
                        @endforeach
                        <td class="c-summary">{{ $row['totals']['ratio'] }}</td>
                        <td class="c-summary">{{ $row['totals']['percent'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + $subjectCount }}">No active students in this section.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</body>
</html>
