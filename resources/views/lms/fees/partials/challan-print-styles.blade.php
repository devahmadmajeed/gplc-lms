<style>
    :root {
        --challan-a4-w: 297mm;
        --challan-a4-h: 210mm;
        --challan-pad: 8mm;
    }
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        padding: 0;
        color: #111;
        background: #fff;
        font-family: Arial, Helvetica, 'Helvetica Neue', sans-serif;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    @page {
        size: A4 landscape;
        margin: 8mm;
    }
    .challan-print-root,
    .challan-page {
        width: 100%;
        max-width: var(--challan-a4-w);
        margin: 0 auto;
        padding: var(--challan-pad);
        page-break-inside: avoid;
        break-inside: avoid-page;
        background: #fff;
    }
    .challan-page {
        page-break-after: always;
        break-after: page;
    }
    .challan-page:last-child {
        page-break-after: auto;
        break-after: auto;
    }
    .challan-grid-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .challan-toolbar {
        width: 100%;
        max-width: var(--challan-a4-w);
        margin: 0 auto 1rem;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }
    .challan-toolbar button {
        border: 1px solid #c9cdd6;
        border-radius: 8px;
        background: #fff;
        color: #111;
        padding: 0.55rem 1.25rem;
        font: inherit;
        font-size: 0.8125rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 1px 3px rgb(20 24 32 / 0.08);
    }
    .challan-toolbar button:hover {
        background: #f7f8fa;
    }
@php $forBrowserPdf = (bool) ($forBrowserPdf ?? false); @endphp
@if ($forBrowserPdf)
    html, body {
        width: 297mm;
        min-height: 210mm;
        background: #fff !important;
        padding: 0 !important;
    }
    .challan-print-root,
    .challan-page {
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
        box-shadow: none !important;
        background: #fff !important;
    }
    .no-print { display: none !important; }
@else
    @media print {
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            width: auto;
            height: auto;
            background: #fff !important;
        }
        .no-print { display: none !important; }
        .challan-print-root,
        .challan-page {
            margin: 0;
            padding: 0;
            box-shadow: none;
            max-width: none;
            background: #fff;
        }
        .challan-print-root {
            page-break-after: avoid;
            break-after: avoid-page;
        }
    }
    @media screen {
        body {
            padding: 1rem;
            background: #dfe2e8;
        }
        .challan-print-root,
        .challan-page {
            background: #fff;
            box-shadow: 0 12px 36px rgb(26 31 46 / 0.08);
        }
    }
    @include('lms.partials.print-screen-padding', ['wrap' => false])
@endif
</style>
