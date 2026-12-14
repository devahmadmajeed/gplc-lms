@php
    $pageMarginVerticalMm = 9;
    $pageMarginSideMm = 11;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $pageHeightMm = 297 - ($pageMarginVerticalMm * 2);
    $headerBlockMm = 28;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Result cards — '.$examLabel.' — '.$batch->displayLabel()) }}</title>
    <style>
        :root {
            --ink: #0f172a;
            --ink-soft: #334155;
            --muted: #64748b;
            --line: #cbd5e1;
            --panel: #f1f5f9;
            --accent: #0c4a6e;
            --accent-soft: #e0f2fe;
            --pass: #14532d;
            --pass-bg: #ecfdf5;
            --pass-border: #86efac;
            --fail: #7f1d1d;
            --fail-bg: #fef2f2;
            --fail-border: #fca5a5;
            --display: Georgia, 'Times New Roman', Times, serif;
            --body: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        @page {
            size: A4 portrait;
            margin: {{ $pageMarginVerticalMm }}mm {{ $pageMarginSideMm }}mm;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #dbe4ee;
            color: var(--ink);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: var(--body);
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
            color: var(--ink);
            font-weight: 600;
            cursor: pointer;
        }

        .no-print .primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .no-print .meta {
            font-size: 12px;
            color: var(--muted);
            margin-left: auto;
        }

        .sheet-page {
            width: {{ $pageWidthMm }}mm;
            min-height: {{ $pageHeightMm }}mm;
            margin: 0 auto 12px;
            padding: 0;
            background: #fff;
            box-shadow: 0 8px 28px rgb(15 23 42 / 0.12);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            page-break-after: always;
            break-after: page;
        }

        .sheet-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .sheet-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 5mm 5mm 6mm;
        }

        /* —— Header —— */
        .sheet-header {
            position: relative;
            display: grid;
            grid-template-columns: {{ $headerBlockMm }}mm 1fr {{ $headerBlockMm }}mm;
            align-items: center;
            gap: 3mm;
            padding: 5mm 5mm 4.5mm;
            background: #fff;
            color: var(--ink);
            border-bottom: 1px solid var(--line);
        }

        .sheet-header::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 2.5mm;
            background: linear-gradient(90deg, #0c4a6e 0%, #0284c7 50%, #0c4a6e 100%);
        }

        .sheet-header__logo {
            width: {{ $headerBlockMm }}mm;
            height: {{ $headerBlockMm }}mm;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #fff;
            background-repeat: no-repeat;
            background-position: center;
            background-size: contain;
            border-radius: 2mm;
            padding: 1mm;
        }

        .sheet-header__logo--left {
            @if ($logoLeftUrl)
                background-image: url("{{ $logoLeftUrl }}");
            @endif
        }

        .sheet-header__logo--right {
            justify-self: end;
            @if ($logoRightUrl)
                background-image: url("{{ $logoRightUrl }}");
            @endif
        }

        .sheet-header__text {
            grid-column: 2;
            text-align: center;
            padding: 0 2mm;
            min-width: 0;
        }

        .sheet-header__text .institute {
            margin: 0;
            font-family: var(--display);
            font-size: 22px;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: 0.01em;
            color: var(--accent);
            text-wrap: balance;
        }

        .sheet-header__text .report-title {
            display: inline-block;
            margin: 2.5mm 0 0;
            padding: 1mm 4mm;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            background: var(--accent-soft);
            border: 1px solid #bae6fd;
            border-radius: 999px;
        }

        /* —— Personal info —— */
        .info-panel {
            margin-bottom: 4mm;
            border: 1.5pt solid var(--accent);
            border-radius: 3mm;
            overflow: hidden;
            background: #fff;
        }

        .info-panel__label {
            margin: 0;
            padding: 1.6mm 3.5mm;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #fff;
            background: var(--accent);
        }

        .info-panel__grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
        }

        .info-field {
            padding: 3mm 3.5mm;
            border-top: 1px solid var(--line);
            background: #fff;
        }

        .info-field:nth-child(odd):not(.info-field--full) {
            border-right: 1px solid var(--line);
        }

        .info-field--full {
            grid-column: 1 / -1;
            border-right: none;
            background: #fff;
        }

        .info-field__key {
            display: block;
            margin: 0 0 0.8mm;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .info-field__value {
            margin: 0;
            font-family: var(--display);
            font-size: 14.5px;
            font-weight: 600;
            line-height: 1.25;
            color: var(--ink);
        }

        .info-field--full .info-field__value {
            color: var(--accent);
        }

        /* —— Marks table —— */
        table.report {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            font-size: 10.5pt;
            border: 1px solid var(--line);
            border-radius: 2.5mm;
            overflow: hidden;
        }

        table.report th,
        table.report td {
            border-bottom: 1px solid var(--line);
            border-right: 1px solid var(--line);
            padding: 2mm 1.8mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }

        table.report th:last-child,
        table.report td:last-child {
            border-right: none;
        }

        table.report tbody tr:last-child td {
            border-bottom: none;
        }

        table.report tbody tr.row-totals td {
            background: #f3f4f6;
            font-weight: 700;
        }

        table.report thead th {
            background: var(--accent);
            color: #fff;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        table.report .c-subject {
            text-align: left;
            font-weight: 600;
            padding-left: 2.5mm;
        }

        table.report .c-pass {
            color: var(--pass);
            font-weight: 700;
        }

        table.report .c-fail {
            color: var(--fail);
            font-weight: 700;
        }

        table.report .c-absent {
            color: var(--fail);
            font-weight: 700;
        }

        table.report tr.row-fail td {
            background: #fef2f2;
        }

        /* —— Overall remarks (prominent bordered section) —— */
        .remarks-panel {
            margin-top: 4.5mm;
            border: 2pt solid var(--ink);
            border-radius: 3mm;
            overflow: hidden;
            background: #fff;
        }

        .remarks-panel--pass {
            border-color: #16a34a;
        }

        .remarks-panel--fail {
            border-color: #dc2626;
        }

        .remarks-panel__head {
            margin: 0;
            padding: 1.8mm 4mm;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            text-align: center;
            color: #fff;
            background: var(--ink);
        }

        .remarks-panel--pass .remarks-panel__head {
            background: #15803d;
        }

        .remarks-panel--fail .remarks-panel__head {
            background: #b91c1c;
        }

        .remarks-panel__body {
            padding: 4mm 4mm 3.5mm;
            text-align: center;
            background: var(--panel);
        }

        .remarks-panel--pass .remarks-panel__body {
            background: var(--pass-bg);
        }

        .remarks-panel--fail .remarks-panel__body {
            background: var(--fail-bg);
        }

        .remarks-panel__status {
            margin: 0;
            font-family: var(--display);
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            line-height: 1.1;
        }

        .remarks-panel--pass .remarks-panel__status {
            color: var(--pass);
        }

        .remarks-panel--fail .remarks-panel__status {
            color: var(--fail);
        }

        /* —— Signatures —— */
        .signatures {
            margin-top: auto;
            padding-top: 12mm;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18mm;
            text-align: center;
        }

        .signatures .line {
            border-top: 1.5pt solid var(--ink);
            padding-top: 2.2mm;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .empty-state {
            margin: 20mm auto;
            text-align: center;
            font-size: 14px;
            color: var(--muted);
        }

        @media screen {
            .sheet-page {
                min-height: 0;
                content-visibility: auto;
                contain-intrinsic-size: auto 220mm;
                box-shadow: 0 2px 10px rgb(15 23 42 / 0.1);
            }

            .sheet-body {
                padding: 4mm 4.5mm 5mm;
            }

            .signatures {
                padding-top: 8mm;
            }

            .sheet-header__text .institute {
                font-size: 20px;
            }
        }

        @media print {
            html, body { background: #fff; }
            .sheet-page {
                box-shadow: none;
                margin: 0;
                width: auto;
                min-height: {{ $pageHeightMm }}mm;
            }
            .no-print { display: none !important; }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ staff_route('mid-term-results.index', array_filter([
            'batch_id' => $batch->id,
        ])).'#generate-result-cards' }}">← Back to Mid Term results</a>
        <span class="meta">{{ count($cards) }} card{{ count($cards) === 1 ? '' : 's' }} · one per printed page</span>
    </div>

    @forelse ($cards as $card)
        @php
            $isUnsatisfactory = $card['overall_remarks'] === 'Unsatisfactory';
        @endphp
        <div class="sheet-page">
            <header class="sheet-header">
                <div class="sheet-header__logo sheet-header__logo--left" role="img" aria-label="Left logo"></div>
                <div class="sheet-header__text">
                    <p class="institute">{{ $instituteName }}</p>
                    <p class="report-title">Result Card</p>
                </div>
                <div class="sheet-header__logo sheet-header__logo--right" role="img" aria-label="Right logo"></div>
            </header>

            <div class="sheet-body">
                <section class="info-panel" aria-label="Student details">
                    <p class="info-panel__label">Student details</p>
                    <div class="info-panel__grid">
                        <div class="info-field">
                            <span class="info-field__key">Name</span>
                            <p class="info-field__value">{{ $card['name'] }}</p>
                        </div>
                        <div class="info-field">
                            <span class="info-field__key">Father name</span>
                            <p class="info-field__value">{{ $card['father_name'] }}</p>
                        </div>
                        <div class="info-field">
                            <span class="info-field__key">Section</span>
                            <p class="info-field__value">{{ $card['section'] }}</p>
                        </div>
                        <div class="info-field">
                            <span class="info-field__key">Roll no</span>
                            <p class="info-field__value">{{ $card['roll'] }}</p>
                        </div>
                        <div class="info-field info-field--full">
                            <span class="info-field__key">Exam</span>
                            <p class="info-field__value">{{ $examLabel }}</p>
                        </div>
                    </div>
                </section>

                <table class="report">
                    <colgroup>
                        <col style="width: 12mm">
                        <col>
                        <col style="width: 24mm">
                        <col style="width: 28mm">
                        <col style="width: 24mm">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Sr No.</th>
                            <th>Subject</th>
                            <th>Total</th>
                            <th>Obtained</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($card['subjects'] as $row)
                        <tr @class(['row-fail' => $row['remarks'] === 'Fail'])>
                            <td>{{ $row['sr'] }}</td>
                            <td class="c-subject">{{ $row['subject'] }}</td>
                            <td>{{ number_format($row['total'], 0) }}</td>
                            <td @class(['c-absent' => ! empty($row['absent'])])>
                                @if (! empty($row['absent']))
                                    Absent
                                @elseif ($row['obtained'] !== null)
                                    {{ \App\Support\MarkDisplay::format($row['obtained']) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td @class([
                                'c-pass' => $row['remarks'] === 'Pass',
                                'c-fail' => $row['remarks'] === 'Fail',
                            ])>
                                {{ $row['remarks'] ?? '—' }}
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="5">No subjects assigned to this section.</td>
                            </tr>
                        @endforelse
                        @if (($card['subjects'] ?? []) !== [])
                            <tr class="row-totals">
                                <td></td>
                                <td class="c-subject">Total</td>
                                <td>{{ number_format((float) ($card['total_marks'] ?? 0), 0) }}</td>
                                <td>
                                    @if (($card['obtained_marks'] ?? null) !== null)
                                        {{ \App\Support\MarkDisplay::format($card['obtained_marks']) }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td></td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <section
                    class="remarks-panel {{ $isUnsatisfactory ? 'remarks-panel--fail' : 'remarks-panel--pass' }}"
                    aria-label="Overall remarks"
                >
                    <p class="remarks-panel__head">Overall remarks</p>
                    <div class="remarks-panel__body">
                        <p class="remarks-panel__status">{{ $card['overall_remarks'] }}</p>
                    </div>
                </section>

                <div class="signatures">
                    <div>
                        <div class="line">Admin Officer</div>
                    </div>
                    <div>
                        <div class="line">Principal</div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="sheet-page">
            <p class="empty-state">No active students found in this section.</p>
        </div>
    @endforelse
</body>
</html>
