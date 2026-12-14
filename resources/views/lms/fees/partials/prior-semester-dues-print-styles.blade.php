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
    .screen-toolbar { display: flex; justify-content: flex-end; margin-bottom: 1rem; }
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
    .logo-slot { flex: 0 0 auto; min-width: 120px; max-width: 38%; }
    .logo-slot img { display: block; max-height: 80px; max-width: 100%; width: auto; object-fit: contain; }
    .logo-slot .fallback {
        width: 72px; height: 72px; display: flex; align-items: center; justify-content: center;
        border: 2px dashed var(--border); font-size: 12px; font-weight: 700; text-align: center; color: var(--muted); padding: 8px;
    }
    .meta { flex: 0 1 auto; min-width: 0; margin-left: auto; text-align: right; }
    .meta h1 { margin: 0 0 4px; font-size: 1.5rem; font-weight: 900; letter-spacing: -0.02em; line-height: 1.15; }
    .meta .subtitle { margin: 0 0 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); }
    .meta dl { margin: 0; font-size: 14px; text-align: right; line-height: 1.35; }
    .meta dd { margin: 0 0 3px; font-weight: 800; color: var(--text); }
    .pending-summary {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
        border: 1.5px solid var(--border);
    }
    .pending-summary th,
    .pending-summary td {
        border: 1px solid var(--border);
        padding: 7px 8px;
        font-size: 12px;
        line-height: 1.25;
        white-space: nowrap;
    }
    .pending-summary th { background: var(--header-bg); font-weight: 700; text-align: left; }
    .pending-summary td { text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; }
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
    .ledger-print-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 6px; border: 1.5px solid var(--border); }
    .ledger-print-table th, .ledger-print-table td {
        border: 1px solid var(--border); padding: 6px 8px; vertical-align: middle; font-weight: 400; color: var(--text); font-size: 13px; line-height: 1.25;
    }
    .ledger-print-table thead th { background: var(--header-bg); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }
    .ledger-print-table td.num, .ledger-print-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
    .ledger-print-table tbody tr:nth-child(even) td { background: #f8fafc; }
    .ledger-print-table tbody tr.fee-ledger-row--fine td { background: #fff1f2; }
    .ledger-print-table tbody tr.fee-ledger-row--fine:nth-child(even) td { background: #ffe4e6; }
    .fee-ledger-total-box__label { display: none; }
    .fee-ledger-total-box__amount { display: block; font-size: 13px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .fee-ledger-total-box--due { background: #fef3c7; color: #78350f; text-align: right; }
    .fee-ledger-total-box--received { background: #d1fae5; color: #065f46; text-align: right; }
    .fee-ledger-total-box--balance { background: #e0f2fe; color: #0c4a6e; text-align: right; }
    .bottom-grid { margin-top: 16px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 14px 18px; }
    .footer-card { width: 100%; max-width: 20rem; }
    .box-title { margin: 0 0 6px; font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
    .sum-table { width: 100%; border-collapse: collapse; }
    .sum-table th, .sum-table td { border: 1px solid var(--border); padding: 7px 8px; white-space: nowrap; }
    .sum-table th { background: var(--header-bg); font-size: 13px; font-weight: 700; text-align: left; width: 58%; }
    .sum-table td { font-size: 13px; text-align: right; font-variant-numeric: tabular-nums; }
    .package-details-table thead th { font-size: 11px; text-transform: uppercase; text-align: center; }
    .empty-note { padding: 10px 12px; border: 1.5px solid var(--border); font-size: 13px; font-weight: 800; }
    @media print {
        body { max-width: none; margin: 0; padding: 5mm 8mm; font-size: 11px; background: #fff; }
        .no-print { display: none !important; }
        .ledger-sheet { border: none; border-radius: 0; padding: 0; box-shadow: none; background: #fff; }
        .ledger-print-table th, .ledger-print-table td { padding: 3px 6px; font-size: 10px; }
        .pending-summary th, .pending-summary td { padding: 4px 6px; font-size: 10px; }
    }
    @include('lms.partials.print-screen-padding', ['wrap' => false])
</style>
