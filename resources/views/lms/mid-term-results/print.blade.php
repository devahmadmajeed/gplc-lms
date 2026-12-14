@php
    $subjects = $report['subjects'];
    $students = $report['students'];
    $subjectCount = count($subjects);
    $passMark = $report['pass_mark'];
    $subjectTotal = $report['subject_total'];
    $grandMax = $report['grand_max'];

    $pageMarginTopMm = 8;
    $pageMarginBottomMm = 8;
    $pageMarginLeftMm = 5;
    $pageMarginRightMm = 12;
    $footerSpaceMm = 6;
    $pageWidthMm = 297 - $pageMarginLeftMm - $pageMarginRightMm;
    $pageHeightMm = 210 - $pageMarginTopMm - $pageMarginBottomMm;

    $headerBlockMm = 30;
    $tableHeadMm = 8;
    $longestRoll = 'Roll';
    $longestName = 'Student name';
    foreach ($students as $row) {
        $roll = (string) ($row['roll'] ?? '');
        if (mb_strlen($roll) > mb_strlen($longestRoll)) {
            $longestRoll = $roll;
        }
        $name = (string) ($row['name'] ?? '');
        if (mb_strlen($name) > mb_strlen($longestName)) {
            $longestName = $name;
        }
    }
    $rollColMm = max(18, min(26, (int) ceil(mb_strlen($longestRoll) * 2.1 + 3)));
    // Prefer full names: size from longest name, then shrink subject columns to fit.
    $nameColMm = max(42, min(78, (int) ceil(mb_strlen($longestName) * 1.85 + 4)));
    $totalColMm = 16;
    $remarksColMm = 24;
    $summaryColsMm = $totalColMm + $remarksColMm;
    $tableSafetyMm = 1.5;
    $subjectBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm - $summaryColsMm - $tableSafetyMm);
    $subjectColMm = $subjectCount > 0
        ? floor(($subjectBudgetMm / $subjectCount) * 100) / 100
        : 12;
    // If subjects would be too wide for the page, keep the name width and compress subjects further.
    $minSubjectColMm = $subjectCount >= 8 ? 9.0 : ($subjectCount >= 6 ? 10.0 : 11.0);
    if ($subjectCount > 0 && $subjectColMm < $minSubjectColMm) {
        $needed = $subjectCount * $minSubjectColMm;
        $available = max(1, $pageWidthMm - $rollColMm - $summaryColsMm - $tableSafetyMm);
        if ($needed < $available) {
            $nameColMm = max(36, $available - $needed);
            $subjectColMm = $minSubjectColMm;
        } else {
            $nameColMm = max(36, min($nameColMm, $available * 0.42));
            $subjectBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm - $summaryColsMm - $tableSafetyMm);
            $subjectColMm = floor(($subjectBudgetMm / $subjectCount) * 100) / 100;
        }
    }
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Mid Term Result — '.$batch->displayLabel()) }}</title>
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
            width: 100%;
        }

        table.meta {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 13px;
            line-height: 1.35;
            margin-bottom: 0;
        }

        table.meta th,
        table.meta td {
            border: 1px solid #0f172a;
            padding: 1.4mm 2mm;
            vertical-align: middle;
            text-align: left;
        }

        table.meta th {
            background: #dbeafe;
            font-weight: 700;
            white-space: nowrap;
            width: 32mm;
        }

        table.meta td {
            font-weight: 400;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
            padding: 1mm 0.8mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
            overflow: hidden;
        }

        table.report thead th {
            background: #dbeafe;
            font-weight: 700;
            height: auto;
            min-height: {{ $tableHeadMm }}mm;
            white-space: normal;
            overflow: hidden;
            text-overflow: clip;
            font-size: 7.5pt;
            line-height: 1.1;
            word-break: break-word;
            hyphens: auto;
            padding: 1mm 0.5mm;
        }

        table.report thead th.c-roll,
        table.report thead th.c-name,
        table.report thead th.c-total,
        table.report thead th.c-remarks {
            white-space: nowrap;
            font-size: 8.5pt;
        }

        table.report .c-roll {
            white-space: nowrap;
            font-weight: 700;
        }

        table.report .c-name {
            text-align: left;
            font-weight: 700;
            white-space: normal;
            overflow: visible;
            word-break: break-word;
            line-height: 1.25;
            padding-left: 1.2mm;
            padding-right: 1.2mm;
        }

        table.report tbody td:not(.c-roll):not(.c-name):not(.c-total):not(.c-remarks) {
            font-size: 8.5pt;
            padding: 1mm 0.4mm;
        }

        table.report .c-total,
        table.report .c-remarks {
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
        <a href="{{ staff_route('mid-term-results.index', ['batch_id' => $batch->id]) }}">← Back</a>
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
                <p class="report-title">Mid Term Result Report</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if (! empty($logoRightDataUrl))
                    <img src="{{ $logoRightDataUrl }}" alt="">
                @endif
            </div>
        </header>

        <div class="section-details">
            <table class="meta">
                <colgroup>
                    <col style="width: 32mm">
                    <col>
                    <col style="width: 32mm">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th>Class / section</th>
                        <td colspan="3" title="{{ $batch->displayLabel() }}">{{ $batch->displayLabel() }}</td>
                    </tr>
                    <tr>
                        <th>Period</th>
                        <td>{{ $periodLabel }}</td>
                        <th>Exam</th>
                        <td>{{ $examLabel ?: '—' }}</td>
                    </tr>
                    <tr>
                        <th>Passing marks</th>
                        <td>{{ rtrim(rtrim(number_format($passMark, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($subjectTotal, 2), '0'), '.') }} (per subject)</td>
                        <th>Students</th>
                        <td>{{ count($students) }}</td>
                    </tr>
                    @if (! empty($filterLabel))
                        <tr>
                            <th>Filter</th>
                            <td colspan="3">{{ $filterLabel }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <table class="report">
            <colgroup>
                <col style="width: {{ $rollColMm }}mm">
                <col style="width: {{ $nameColMm }}mm">
                @foreach ($subjects as $subject)
                    <col style="width: {{ number_format($subjectColMm, 2, '.', '') }}mm">
                @endforeach
                <col style="width: {{ $totalColMm }}mm">
                <col style="width: {{ $remarksColMm }}mm">
            </colgroup>
            <thead>
                <tr>
                    <th class="c-roll">Roll</th>
                    <th class="c-name">Student name</th>
                    @foreach ($subjects as $subject)
                        <th title="{{ $subject['name'] }}">{{ $subject['name'] }}</th>
                    @endforeach
                    <th class="c-total">Total</th>
                    <th class="c-remarks">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $row)
                    <tr>
                        <td class="c-roll">{{ $row['roll'] }}</td>
                        <td class="c-name" title="{{ $row['name'] }}">{{ $row['name'] }}</td>
                        @foreach ($row['cells'] as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                        <td class="c-total">{{ $row['total_label'] }}</td>
                        <td class="c-remarks">{{ $row['remarks'] }}</td>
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
