@php
    $pageMarginTopMm = 9.5;
    $pageMarginBottomMm = 12;
    $pageMarginSideMm = 8;
    $footerSpaceMm = 4;
    // A4 portrait: 210mm wide × 297mm tall
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $pageHeightMm = 297 - $pageMarginTopMm - $pageMarginBottomMm;

    $headerBlockMm = 36;
    $logoColMm = 22;
    $detailsBlockMm = 1;
    $tableHeadMm = 7;
    $rowHeightMm = 4.2;
    $tableBodyBudgetMm = $pageHeightMm - $headerBlockMm - $detailsBlockMm - $tableHeadMm - $footerSpaceMm;
    $maxRowsPerPage = max(1, (int) floor($tableBodyBudgetMm / $rowHeightMm));

    $roster = $printSheets[0]['sheet']['students'] ?? [];
    $studentPages = count($roster) > 0
        ? array_chunk($roster, $maxRowsPerPage)
        : [[]];
    $documentTitle = $printSheets[0]['sheet']['monthLabel'] ?? '';
    $classSectionLabel = $printSheets[0]['sheet']['classSectionLabel'] ?? '';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Attendance — '.$documentTitle.' — '.$classSectionLabel) }}</title>
    @include('partials.poppins-font')
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $pageMarginTopMm }}mm {{ $pageMarginSideMm }}mm {{ $pageMarginBottomMm }}mm;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
        }

        body {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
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
            align-items: center;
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
            overflow: hidden;
        }

        .sheet-header {
            display: grid;
            grid-template-columns: {{ $logoColMm }}mm minmax(0, 1fr);
            align-items: center;
            width: 100%;
            margin-bottom: 1mm;
        }

        .sheet-header__logo {
            width: {{ $logoColMm }}mm;
            min-height: 24mm;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .sheet-header__logo img {
            max-width: 100%;
            max-height: 24mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        .sheet-header__logo .logo-ph {
            font-size: 7px;
            color: #64748b;
            text-align: center;
            line-height: 1.2;
        }

        .sheet-header__text {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-width: 0;
            padding: 0 2mm;
        }

        .sheet-header__text .institute,
        .sheet-header__text .report-title,
        .sheet-header__text .sheet-subject,
        .sheet-header__text .sheet-month {
            margin: 0;
            width: 100%;
            font-family: 'Times New Roman', Times, serif;
            text-align: center;
            color: #0f172a;
        }

        .sheet-header__text .institute {
            font-size: 26pt;
            font-weight: 700;
            line-height: 1.05;
        }

        .sheet-header__text .report-title,
        .sheet-header__text .sheet-subject {
            margin-top: 0.4mm;
            font-size: 18pt;
            font-weight: 700;
            line-height: 1.1;
        }

        .sheet-header__text .sheet-month {
            margin-top: 0.3mm;
            font-size: 11pt;
            font-weight: 700;
            font-style: italic;
            line-height: 1.15;
        }

        table.register {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            margin-bottom: {{ $footerSpaceMm }}mm;
        }

        table.register th,
        table.register td {
            border: 1px solid #0f172a;
            padding: 0 0.4mm;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
            line-height: 1.05;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            font-weight: 400;
        }

        table.register thead th {
            height: {{ $tableHeadMm }}mm;
            font-weight: 700;
            background: #fff;
        }

        table.register tbody tr {
            height: {{ $rowHeightMm }}mm;
        }

        table.register .c-name {
            text-align: left;
            padding-left: 1.2mm;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        table.register .c-roll {
            white-space: nowrap;
        }

        table.register .c-mark {
            letter-spacing: -0.02em;
        }

        @media print {
            html, body {
                background: #fff;
            }

            .no-print {
                display: none !important;
            }

            .sheet-page {
                margin: 0;
                width: {{ $pageWidthMm }}mm;
                max-width: 100%;
                box-shadow: none;
                page-break-after: always;
                overflow: hidden;
            }

            .sheet-page:last-child {
                page-break-after: auto;
            }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ route('attendance.sheets', ['batch_id' => $batch->id]) }}">← Back to options</a>
    </div>

    @foreach ($printSheets as $printSheet)
        @php
            $sheet = $printSheet['sheet'];
            $heading = $printSheet['heading'];
            $columns = $sheet['columns'] ?? [];
            $columnCount = count($columns);
            $nameColMm = 54;
            $rollColMm = 28;
            $daysBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm);
            $dayColMm = $columnCount > 0 ? $daysBudgetMm / $columnCount : 6.3;
            if ($columnCount > 0 && $dayColMm < 3.4) {
                $nameColMm = max(36, $nameColMm - (($columnCount - 19) * 0.8));
                $daysBudgetMm = max(1, $pageWidthMm - $rollColMm - $nameColMm);
                $dayColMm = $daysBudgetMm / $columnCount;
            }
        @endphp
        @foreach ($studentPages as $pageStudents)
            <section class="sheet-page sheet-page--fit">
                <header class="sheet-header">
                    <div class="sheet-header__logo sheet-header__logo--left">
                        @if (! empty($logoLeftDataUrl))
                            <img src="{{ $logoLeftDataUrl }}" alt="">
                        @endif
                    </div>
                    <div class="sheet-header__text">
                        <p class="institute">{{ $heading['college'] }}</p>
                        <p class="report-title">{{ $heading['title'] }}</p>
                        @if (filled($heading['subjectSection']))
                            <p class="sheet-subject">{{ $heading['subjectSection'] }}</p>
                        @endif
                        <p class="sheet-month"><i>{{ $heading['monthYear'] }}</i></p>
                    </div>
                </header>

                <table class="register">
                    <colgroup>
                        <col style="width: {{ $rollColMm }}mm">
                        <col style="width: {{ $nameColMm }}mm">
                        @foreach ($columns as $column)
                            <col style="width: {{ number_format($dayColMm, 2, '.', '') }}mm">
                        @endforeach
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="c-roll">Roll Number</th>
                            <th class="c-name">Student's Name</th>
                            @foreach ($columns as $column)
                                <th>{{ $column['header'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pageStudents as $index => $row)
                            <tr>
                                <td class="c-roll">{{ $row['roll'] }}</td>
                                <td class="c-name" title="{{ $row['name'] }}">{{ $row['name'] }}</td>
                                @foreach ($columns as $column)
                                    @php
                                        $mark = $includeMarks
                                            ? ($sheet['marks'][$row['student_id']][$column['key']] ?? '')
                                            : '';
                                    @endphp
                                    <td class="c-mark">{{ $mark }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + $columnCount }}">No active students in this section.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    @endforeach

</body>
</html>
