@php
    $ledgerLogoUrl = \App\Support\InstituteBranding::receiptLogoAssetUrl();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Fee ledger — '.$student->full_name) }}</title>
    @include('partials.poppins-font')
    @vite(['resources/css/app.css'])
    <style>
        :root {
            --border: #0f172a;
            --header-bg: #e2e8f0;
            --text: #0f172a;
            --muted: #475569;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0 auto;
            max-width: 72rem;
            padding: 1.75rem 2rem 2.25rem;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.35;
            color: var(--text);
            background: #f1f5f9;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .screen-toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
        }
        .screen-toolbar button {
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            background: #fff;
            padding: 0.55rem 1rem;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
        }
        .screen-toolbar button:hover {
            background: #e2e8f0;
        }
        .ledger-sheet {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            padding: 1.5rem 1.75rem 1.75rem;
            box-shadow: 0 1px 3px rgb(15 23 42 / 0.08);
        }
        .top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 2px solid var(--border);
        }
        .logo-slot {
            flex: 0 0 auto;
            min-width: 120px;
            max-width: 38%;
        }
        .logo-slot img {
            display: block;
            max-height: 80px;
            max-width: 100%;
            width: auto;
            object-fit: contain;
        }
        .logo-slot .fallback {
            width: 72px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px dashed var(--border);
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            color: var(--muted);
            padding: 8px;
        }
        .meta {
            flex: 0 1 auto;
            min-width: 0;
            margin-left: auto;
            text-align: right;
        }
        .meta h1 {
            margin: 0 0 6px;
            font-size: 1.5rem;
            font-weight: 900;
            letter-spacing: -0.02em;
            line-height: 1.15;
        }
        .meta dl {
            margin: 0;
            font-size: 14px;
            text-align: right;
            line-height: 1.35;
        }
        .meta dd {
            margin: 0 0 3px;
            font-weight: 800;
            color: var(--text);
        }
        .meta dd:last-child {
            margin-bottom: 0;
        }
        .section-title {
            margin: 14px 0 6px;
            font-size: 14px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text);
            border-left: 4px solid var(--border);
            padding-left: 8px;
            line-height: 1.25;
        }
        .ledger-print-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 6px;
            border: 1.5px solid var(--border);
        }
        .ledger-print-table th,
        .ledger-print-table td {
            border: 1px solid var(--border);
            padding: 6px 8px;
            vertical-align: middle;
            font-weight: 400;
            color: var(--text);
            font-size: 13px;
            line-height: 1.25;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        .ledger-print-table td.desc {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
        .ledger-print-table tbody td {
            font-size: 13px;
            font-weight: 400;
        }
        .ledger-print-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        .ledger-print-table tbody tr.fee-ledger-row--fine td {
            background: #fff1f2;
        }
        .ledger-print-table tbody tr.fee-ledger-row--fine:nth-child(even) td {
            background: #ffe4e6;
        }
        .ledger-print-table td.num,
        .ledger-print-table th.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            overflow: visible;
            text-overflow: clip;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            font-weight: 400;
        }
        .ledger-print-table th.num {
            font-weight: 700;
        }
        .ledger-print-table td.num.fee-ledger-received--bold {
            font-weight: 700;
        }
        .ledger-print-table td.desc {
            font-weight: 400;
        }
        .ledger-print-table td.mono {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            font-weight: 400;
        }
        .ledger-print-table tfoot td {
            border-top: 1.5px solid var(--border);
            padding: 7px 8px;
            vertical-align: middle;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            white-space: nowrap;
            overflow: visible;
            text-overflow: clip;
        }
        .fee-ledger-total-box__label {
            display: none;
        }
        .fee-ledger-total-box__amount {
            display: block;
            font-size: 13px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .fee-ledger-total-box--due {
            background: #fef3c7;
            color: #78350f;
            text-align: right;
        }
        .fee-ledger-total-box--due .fee-ledger-total-box__label {
            color: #92400e;
        }
        .fee-ledger-total-box--received {
            background: #d1fae5;
            color: #065f46;
            text-align: right;
        }
        .fee-ledger-total-box--balance {
            background: #e0f2fe;
            color: #0c4a6e;
            text-align: right;
        }
        .fee-ledger-total-box--balance .fee-ledger-total-box__label {
            color: #0369a1;
        }
        .bottom-grid {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 14px 18px;
        }
        .footer-card {
            width: 100%;
            max-width: 20rem;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        .box-title {
            margin: 0 0 6px;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text);
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            line-height: 1.2;
        }
        .sum-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        .sum-table th,
        .sum-table td {
            border: 1px solid var(--border);
            padding: 7px 8px;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            white-space: nowrap;
            line-height: 1.25;
        }
        .sum-table th {
            background: var(--header-bg);
            font-size: 13px;
            font-weight: 700;
            text-align: left;
            width: 58%;
            color: var(--text);
        }
        .sum-table td {
            font-size: 13px;
            font-weight: 400;
            text-align: right;
            font-variant-numeric: tabular-nums;
            color: var(--text);
        }
        .package-details-table th,
        .package-details-table td {
            width: auto;
            white-space: nowrap;
        }
        .package-details-table thead th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: center;
        }
        .package-details-table tbody td:first-child,
        .package-details-table thead th:first-child {
            text-align: left;
        }
        .empty-note {
            padding: 10px 12px;
            border: 1.5px solid var(--border);
            font-size: 13px;
            font-weight: 800;
            line-height: 1.3;
        }
        @media print {
            body {
                max-width: none;
                margin: 0;
                padding: 5mm 8mm;
                font-size: 11px;
                line-height: 1.2;
                background: #fff;
            }
            .no-print {
                display: none !important;
            }
            .ledger-sheet {
                border: none;
                border-radius: 0;
                padding: 0;
                box-shadow: none;
                background: #fff;
            }
            .logo-slot img {
                max-height: 64px;
            }
            .logo-slot .fallback {
                width: 64px;
                height: 64px;
                font-size: 10px;
            }
            .meta h1 {
                margin: 0 0 4px;
                font-size: 17px;
                line-height: 1.1;
            }
            .meta dl {
                font-size: 11px;
                line-height: 1.2;
            }
            .meta dd {
                margin: 0 0 2px;
            }
            .section-title {
                margin: 10px 0 4px;
                font-size: 11px;
                line-height: 1.2;
            }
            .ledger-print-table {
                margin-bottom: 4px;
            }
            .ledger-print-table th,
            .ledger-print-table td {
                padding: 3px 6px;
                font-size: 10px;
                line-height: 1.15;
            }
            .ledger-print-table thead th {
                font-size: 9px;
                padding: 4px 6px;
                line-height: 1.1;
            }
            .ledger-print-table tbody td {
                font-size: 10px;
            }
            .ledger-print-table tfoot td {
                padding: 4px 6px;
            }
            .fee-ledger-total-box__amount {
                font-size: 10px;
                line-height: 1.1;
            }
            .bottom-grid {
                margin-top: 12px;
                gap: 10px 14px;
            }
            .footer-card {
                max-width: 17rem;
            }
            .box-title {
                margin: 0 0 4px;
                font-size: 11px;
                line-height: 1.1;
            }
            .sum-table th,
            .sum-table td {
                padding: 4px 6px;
                line-height: 1.15;
            }
            .sum-table th,
            .sum-table td {
                font-size: 10px;
            }
            .package-details-table thead th {
                font-size: 8px;
            }
            .empty-note {
                padding: 8px 10px;
                font-size: 10px;
                line-height: 1.2;
            }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print screen-toolbar">
        <button type="button" onclick="window.print()">Print</button>
    </div>
    <div class="ledger-sheet">
    <header class="top">
        <div class="logo-slot">
            @if ($ledgerLogoUrl)
                <img src="{{ $ledgerLogoUrl }}" alt="">
            @else
                <div class="fallback">Logo<br>Settings or reciept-logo</div>
            @endif
        </div>
        <div class="meta">
            <h1>Fee ledger</h1>
            <dl>
                <dd>{{ $student->full_name }}</dd>
                <dd>{{ \App\Support\StudentRoll::display($headerRoll ?? '') }}</dd>
                <dd>{{ $headerSemester }}</dd>
            </dl>
        </div>
    </header>

    @if (! ($showSemesterWiseLedger ?? false) && ! $hasOrphanLedgerRows)
        <p class="empty-note">No fee charges or receipts recorded yet.</p>
    @else
        @foreach ($ledgerSections as $section)
            <h2 class="section-title">
                {{ $section['label'] }}
            </h2>
            @if (count($section['rows'] ?? []) > 0)
                @include('lms.students.partials.fee-ledger-table', ['rows' => $section['rows'], 'forPrint' => true, 'showSectionTotals' => true])
            @elseif (! empty($section['full_waiver_note']))
                <p class="empty-note">{{ $section['full_waiver_note'] }}</p>
            @else
                <p class="empty-note">No charges or receipts for this semester.</p>
            @endif
        @endforeach
        @if ($hasOrphanLedgerRows)
            <h2 class="section-title">Other / not linked to a semester</h2>
            @include('lms.students.partials.fee-ledger-table', ['rows' => $orphanLedger, 'forPrint' => true, 'showSectionTotals' => true])
        @endif
    @endif

    <div class="bottom-grid">
        <div class="footer-card">
            <h3 class="box-title">Package details</h3>
            @include('lms.students.partials.package-details-table', ['forPrint' => true])
        </div>
        <div class="footer-card">
            <h3 class="box-title">Summary</h3>
            <table class="sum-table">
                <tbody>
                    <tr>
                        <th>Total receivable</th>
                        <td>@money($totals['charged'])</td>
                    </tr>
                    <tr>
                        <th>Paid on charges</th>
                        <td>@money($totals['allocated_on_charges'])</td>
                    </tr>
                    <tr>
                        <th>Outstanding</th>
                        <td>@money($totals['outstanding'])</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>
</body>
</html>
