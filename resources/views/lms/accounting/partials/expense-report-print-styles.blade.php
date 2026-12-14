@php
    $pageMarginVerticalMm = $pageMarginVerticalMm ?? 10;
    $pageMarginSideMm = $pageMarginSideMm ?? 10;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $pageHeightMm = 297 - ($pageMarginVerticalMm * 2);
    $headerLogoMm = $headerLogoMm ?? 28;
@endphp
<style>
    :root {
        --ink: #1a1f2e;
        --muted: #5c6478;
        --line: #e2e8f0;
        --line-strong: #cbd5e1;
        --paper: #ffffff;
        --panel: #f8fafc;
        --accent: #1e3a5f;
        --accent-soft: #eef2ff;
        --success: #059669;
        --success-bg: #ecfdf5;
        --danger: #dc2626;
        --danger-bg: #fef2f2;
        --warning: #d97706;
        --warning-bg: #fffbeb;
        --radius: 10px;
        --shadow: 0 1px 3px rgb(15 23 42 / 0.06), 0 4px 16px rgb(15 23 42 / 0.04);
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
        color: var(--ink);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    body.expense-report-print {
        font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        font-size: 10pt;
        line-height: 1.45;
        padding: 16px 0 32px;
    }

    .no-print {
        width: {{ $pageWidthMm }}mm;
        max-width: calc(100% - 24px);
        margin: 0 auto 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: flex-end;
    }

    .no-print button,
    .no-print a {
        font: inherit;
        font-size: 12px;
        font-weight: 600;
        padding: 10px 18px;
        border-radius: 999px;
        border: 1px solid var(--line-strong);
        background: var(--paper);
        color: var(--ink);
        text-decoration: none;
        cursor: pointer;
        box-shadow: var(--shadow);
    }

    .no-print .btn-primary {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .sheet-page {
        width: {{ $pageWidthMm }}mm;
        min-height: {{ $pageHeightMm }}mm;
        margin: 0 auto 18px;
        padding: 6mm 7mm 8mm;
        background: var(--paper);
        border-radius: 4px;
        box-shadow: var(--shadow);
        page-break-after: always;
        break-after: page;
    }

    .sheet-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }

    /* Header */
    .report-header { margin-bottom: 6mm; }

    .report-header__logos {
        display: grid;
        grid-template-columns: {{ $headerLogoMm }}mm 1fr {{ $headerLogoMm }}mm;
        align-items: center;
        gap: 4mm;
    }

    .report-header__logo {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: {{ $headerLogoMm }}mm;
    }

    .report-header__logo--right { justify-self: end; }

    .report-header__logo img {
        max-width: 100%;
        max-height: {{ $headerLogoMm }}mm;
        object-fit: contain;
    }

    .report-header__center { text-align: center; padding: 0 2mm; }

    .report-header__institute {
        margin: 0;
        font-size: 17pt;
        font-weight: 700;
        line-height: 1.15;
        color: var(--ink);
        letter-spacing: -0.01em;
    }

    .report-header__title {
        margin: 1.5mm 0 0;
        font-size: 10pt;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--accent);
    }

    .report-header__meta {
        margin-top: 2.5mm;
        display: flex;
        flex-wrap: wrap;
        gap: 2mm;
        justify-content: center;
    }

    .report-badge {
        display: inline-block;
        padding: 1mm 3mm;
        border-radius: 999px;
        background: var(--accent-soft);
        color: var(--accent);
        font-size: 8pt;
        font-weight: 600;
    }

    .report-badge--muted {
        background: var(--panel);
        color: var(--muted);
    }

    .report-header__rule {
        height: 3px;
        margin-top: 4mm;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--accent) 0%, #3b82f6 50%, var(--accent) 100%);
    }

    /* KPI cards */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 3mm;
        margin-bottom: 6mm;
    }

    .kpi-card {
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 3mm 3.5mm;
        background: var(--panel);
    }

    .kpi-card__label {
        font-size: 7pt;
        font-weight: 600;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--muted);
    }

    .kpi-card__value {
        margin-top: 1.5mm;
        font-size: 12pt;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--ink);
        line-height: 1.1;
    }

    .kpi-card__hint {
        margin-top: 1mm;
        font-size: 7pt;
        color: var(--muted);
    }

    .kpi-card--success { background: var(--success-bg); border-color: #a7f3d0; }
    .kpi-card--success .kpi-card__value { color: var(--success); }

    .kpi-card--danger { background: var(--danger-bg); border-color: #fecaca; }
    .kpi-card--danger .kpi-card__value { color: var(--danger); }

    .kpi-card--accent { background: var(--accent-soft); border-color: #c7d2fe; }
    .kpi-card--accent .kpi-card__value { color: var(--accent); }

    /* Sections */
    .report-section { margin-bottom: 5mm; }

    .report-section__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 3mm;
        margin-bottom: 2.5mm;
    }

    .report-section__title {
        margin: 0;
        font-size: 9.5pt;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--ink);
    }

    .report-section__note {
        font-size: 7.5pt;
        color: var(--muted);
        font-weight: 500;
    }

    .report-card {
        border: 1px solid var(--line);
        border-radius: var(--radius);
        overflow: hidden;
        background: var(--paper);
    }

    /* Tables */
    table.report {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 9pt;
    }

    table.report thead th {
        padding: 2.5mm 3mm;
        background: var(--accent);
        color: #fff;
        font-size: 7.5pt;
        font-weight: 600;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        text-align: left;
        border: none;
    }

    table.report thead th.num { text-align: right; }
    table.report thead th.center { text-align: center; }

    table.report tbody td {
        padding: 2.2mm 3mm;
        border-bottom: 1px solid var(--line);
        vertical-align: middle;
        word-wrap: break-word;
    }

    table.report tbody tr:last-child td { border-bottom: none; }
    table.report tbody tr:nth-child(even) td { background: #fbfdff; }

    table.report td.num,
    table.report tfoot td.num,
    table.report tfoot th.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        font-weight: 600;
    }

    table.report td.center { text-align: center; }

    table.report tfoot td,
    table.report tfoot th {
        padding: 2.5mm 3mm;
        background: var(--panel);
        border-top: 2px solid var(--line-strong);
        font-weight: 700;
        color: var(--ink);
    }

    table.report tr.total-row td {
        background: var(--accent-soft);
        color: var(--accent);
        font-size: 9.5pt;
        font-weight: 700;
    }

    .verify-pill {
        display: inline-flex;
        align-items: center;
        gap: 2mm;
        margin-top: 2.5mm;
        padding: 1.5mm 3mm;
        border-radius: 999px;
        font-size: 7.5pt;
        font-weight: 600;
    }

    .verify-pill--ok { background: var(--success-bg); color: var(--success); }
    .verify-pill--bad { background: var(--danger-bg); color: var(--danger); }

    .page-footer {
        margin-top: auto;
        padding-top: 4mm;
        border-top: 1px solid var(--line);
        font-size: 7.5pt;
        color: var(--muted);
        text-align: center;
    }

    .page-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 5mm;
        padding-top: 2mm;
        font-size: 7.5pt;
        color: var(--muted);
    }

    .page-foot__brand { font-weight: 600; color: var(--ink); }

    @media print {
        html, body { background: #fff; }
        body.expense-report-print { padding: 0; }
        .sheet-page {
            box-shadow: none;
            border-radius: 0;
            width: 100%;
            max-width: 100%;
            min-height: auto;
            margin: 0;
            padding: 0;
        }
        .no-print { display: none !important; }
        table.report thead th { background: var(--accent) !important; color: #fff !important; }
        table.report tbody tr:nth-child(even) td { background: #fbfdff !important; }
        .kpi-card--success { background: var(--success-bg) !important; }
        .kpi-card--danger { background: var(--danger-bg) !important; }
        .kpi-card--accent { background: var(--accent-soft) !important; }
    }
    @include('lms.partials.print-screen-padding', ['wrap' => false])
</style>
