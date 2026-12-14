@php
    $pageMarginVerticalMm = 10;
    $pageMarginSideMm = 10;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $headerBlockMm = 24;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Awarding sheet — '.$subject->name.' — '.$batch->displayLabel()) }}</title>
    @include('partials.poppins-font')
    <style>
        :root {
            --border: #0f172a;
            --header-bg: #e2e8f0;
            --text: #0f172a;
            --muted: #475569;
        }
        @page {
            size: A4 portrait;
            margin: {{ $pageMarginVerticalMm }}mm {{ $pageMarginSideMm }}mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
        }
        body {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            color: var(--text);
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
            font-family: inherit;
        }
        .no-print .primary {
            background: #1e3a8a;
            border-color: #1e3a8a;
            color: #fff;
        }
        .sheet-page {
            width: {{ $pageWidthMm }}mm;
            margin: 0 auto 16px;
            padding: 8mm 7mm 10mm;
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
        .sheet-header__logo--right {
            justify-self: end;
        }
        .sheet-header__logo img {
            max-width: 100%;
            max-height: {{ $headerBlockMm }}mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .sheet-header__text {
            grid-column: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0 2mm;
        }
        .sheet-header__text .institute {
            margin: 0;
            width: 100%;
            font-family: 'Times New Roman', Times, serif;
            font-size: 26px;
            font-weight: 700;
            text-align: center;
            line-height: 1.05;
            color: #0f172a;
        }
        .sheet-header__text .header-class,
        .sheet-header__text .header-subject {
            margin: 0.6mm 0 0;
            width: 100%;
            font-family: 'Times New Roman', Times, serif;
            font-size: 18px;
            font-weight: 400;
            text-align: center;
            line-height: 1.15;
            color: #0f172a;
        }
        .sheet-header__text .header-exam {
            margin: 0.5mm 0 0;
            width: 100%;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
            font-style: italic;
            font-weight: 400;
            text-align: center;
            line-height: 1.15;
            color: #0f172a;
        }
        .ledger-print-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 6px;
            border: 1.5px solid var(--border);
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        .ledger-print-table th,
        .ledger-print-table td {
            border: 1px solid var(--border);
            padding: 8px 10px;
            vertical-align: middle;
            font-weight: 400;
            color: var(--text);
            font-size: 13px;
            line-height: 1.25;
        }
        .ledger-print-table thead th {
            background: var(--header-bg);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text);
            white-space: nowrap;
            padding: 7px 8px;
            line-height: 1.2;
        }
        .ledger-print-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        .ledger-print-table .c-sr {
            width: 4.5rem;
            text-align: center;
        }
        .ledger-print-table .c-roll {
            width: 8rem;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .ledger-print-table .c-obt {
            width: 11rem;
            min-height: 2.25rem;
            height: 2.25rem;
            text-align: center;
        }
        .signatures {
            margin-top: 2.75rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem 3rem;
        }
        .signatures .slot {
            text-align: center;
        }
        .signatures .line {
            border-top: 1.5px solid var(--border);
            margin: 0 auto;
            width: 88%;
            padding-top: 0.55rem;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: var(--text);
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        .empty-note {
            padding: 10px 12px;
            border: 1.5px solid var(--border);
            font-size: 13px;
            font-weight: 800;
            line-height: 1.3;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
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
                width: auto;
                padding: 0;
                box-shadow: none;
            }
            .ledger-print-table th,
            .ledger-print-table td {
                padding: 4px 6px;
                font-size: 10px;
                line-height: 1.15;
            }
            .ledger-print-table thead th {
                font-size: 9px;
                padding: 4px 6px;
            }
            .ledger-print-table .c-obt {
                height: 8mm;
                min-height: 8mm;
            }
            .signatures {
                margin-top: 16mm;
                gap: 10mm 14mm;
            }
            .signatures .line {
                font-size: 10px;
                padding-top: 2.5mm;
            }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ staff_route('awarding-sheets.index', array_filter([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
        ])) }}">← Back</a>
    </div>

    <div class="sheet-page">
        <header class="sheet-header">
            <div class="sheet-header__logo sheet-header__logo--left">
                @if (! empty($logoLeftUrl))
                    <img src="{{ $logoLeftUrl }}" alt="">
                @endif
            </div>
            <div class="sheet-header__text">
                <p class="institute">{{ $instituteName }}</p>
                <p class="header-class">{{ $batch->displayLabel() }}</p>
                <p class="header-subject">Subject: {{ $subject->name }}</p>
                <p class="header-exam">{{ $examLabel }}</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if (! empty($logoRightUrl))
                    <img src="{{ $logoRightUrl }}" alt="">
                @endif
            </div>
        </header>

        @if (count($rows) === 0)
            <p class="empty-note">No active students in this section.</p>
        @else
            <table class="ledger-print-table">
                <thead>
                    <tr>
                        <th class="c-sr">Sr No.</th>
                        <th class="c-roll">Roll No.</th>
                        <th>Name</th>
                        <th class="c-obt">Obtained marks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="c-sr">{{ $row['sr'] }}</td>
                            <td class="c-roll">{{ $row['roll'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td class="c-obt">&nbsp;</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="signatures">
            <div class="slot">
                <div class="line">Sign of Sub Examiner</div>
            </div>
            <div class="slot">
                <div class="line">Sign and Stamp of Principal</div>
            </div>
        </div>
    </div>
</body>
</html>
