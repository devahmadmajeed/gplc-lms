<style>
        :root {
            --receipt-navy: #0f2248;
            --receipt-red: #7b1222;
            --receipt-muted: #6b7280;
            --receipt-line: #e5e7eb;
            --a4-w: 210mm;
            --a4-h: 297mm;
        }

        * { box-sizing: border-box; }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        body.receipt-print-standalone {
            margin: 0;
            padding: 1.5rem 1rem 2.5rem;
            background: #e8eaef;
            color: #111827;
            font-family: Calibri, "Segoe UI", sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body.receipt-print-standalone .no-print {
            width: min(210mm, calc(100vw - 2rem));
            margin: 0 auto 1rem;
            display: flex;
            justify-content: flex-end;
        }

        body.receipt-print-standalone .no-print button {
            border: 1px solid #c9cdd6;
            border-radius: 6px;
            background: #fff;
            color: #1a1f2e;
            padding: 0.6rem 1.5rem;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
        }

        .receipt-page,
        .receipt-screen-wrap,
        .receipt-screen-scale {
            width: var(--a4-w);
            margin: 0 auto;
        }

        .receipt-page {
            height: var(--a4-h);
            overflow: hidden;
            background: #fff;
            box-shadow: 0 10px 30px rgb(15 34 72 / 0.12);
        }

        .receipt-sheet {
            display: flex;
            flex-direction: column;
            width: var(--a4-w);
            min-height: var(--a4-h);
            margin: 0 auto;
            padding: 12mm 14mm 10mm;
            background: #fff;
            color: #111827;
            font-family: Calibri, "Segoe UI", sans-serif;
            transform-origin: top left;
        }

        .receipt-header { margin: 0; }

        .receipt-brand {
            display: grid;
            grid-template-columns: 22mm 1fr 52mm;
            align-items: center;
            gap: 4mm;
        }

        .receipt-brand__crest {
            width: 20mm;
            height: 20mm;
            object-fit: contain;
        }

        .receipt-brand__partner {
            width: 50mm;
            height: auto;
            max-height: 16mm;
            object-fit: contain;
            justify-self: end;
        }

        .receipt-brand__name {
            margin: 0;
            font-size: 18pt;
            font-weight: 700;
            letter-spacing: 0.02em;
            line-height: 1.1;
        }

        .receipt-brand__lead { color: var(--receipt-navy); }
        .receipt-brand__rest { color: var(--receipt-red); }

        .receipt-brand__subtitle {
            margin: 1.5mm 0 0;
            color: var(--receipt-muted);
            font-size: 9pt;
        }

        .receipt-rule {
            height: 0;
            margin: 4mm 0 0;
            border: 0;
            border-top: 1.6pt solid var(--receipt-red);
        }

        .receipt-title {
            margin: 6mm 0 5mm;
            color: var(--receipt-red);
            font-size: 20pt;
            font-weight: 700;
            text-align: center;
        }

        .receipt-meta {
            margin: 0 0 7mm;
        }

        .receipt-meta__row {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 4mm 8mm;
            margin-bottom: 2.2mm;
        }

        .receipt-meta__item {
            display: grid;
            grid-template-columns: 28mm 1fr;
            gap: 3mm;
            align-items: baseline;
        }

        .receipt-meta__item--wide {
            grid-column: 1 / -1;
        }

        .receipt-meta dt {
            margin: 0;
            color: var(--receipt-muted);
            font-size: 10.5pt;
            font-weight: 400;
        }

        .receipt-meta dd {
            margin: 0;
            color: #111827;
            font-size: 11pt;
            font-weight: 700;
        }

        .receipt-fees { margin: 0 0 6mm; }

        .receipt-fees h2 {
            margin: 0 0 2mm;
            color: var(--receipt-navy);
            font-size: 12pt;
            font-weight: 700;
        }

        .receipt-fees table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
        }

        .receipt-fees th,
        .receipt-fees td {
            padding: 2.2mm 2.4mm;
            text-align: right;
            vertical-align: top;
            border-bottom: 0.6pt solid var(--receipt-line);
        }

        .receipt-fees th:first-child,
        .receipt-fees td:first-child {
            text-align: left;
            width: 46%;
        }

        .receipt-fees thead th {
            background: var(--receipt-red);
            color: #fff;
            font-weight: 700;
            border-bottom: 0;
        }

        .receipt-fees tbody td { color: #111827; }

        .receipt-fees .is-outstanding,
        .receipt-fees tfoot td {
            color: var(--receipt-red);
            font-weight: 700;
        }

        .receipt-fees tfoot td {
            border-bottom: 0;
            border-top: 1.2pt solid var(--receipt-red);
            padding-top: 2.4mm;
        }

        .receipt-outstanding-note {
            margin: 1mm 0 5mm;
            font-size: 10.5pt;
            font-weight: 700;
        }

        .receipt-payment-line {
            margin: 0 0 4mm;
            color: var(--receipt-muted);
            font-size: 10.5pt;
        }

        .receipt-payment-line strong {
            color: #111827;
            font-weight: 700;
        }

        .receipt-payment-line__ref { margin-left: 6mm; }

        .receipt-thanks {
            margin: 0 0 10mm;
            font-size: 10.5pt;
        }

        .receipt-void {
            margin: 0 0 6mm;
            color: var(--receipt-red);
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .receipt-office {
            margin: 6mm 0 8mm;
            color: var(--receipt-navy);
            font-size: 11pt;
            font-weight: 700;
        }

        .receipt-footer { margin-top: auto; }

        .receipt-footer .receipt-rule { margin: 0 0 3.5mm; }

        .receipt-footer__row {
            display: flex;
            justify-content: space-between;
            gap: 8mm;
            align-items: flex-end;
        }

        .receipt-footer__name {
            margin: 0;
            color: var(--receipt-navy);
            font-size: 9pt;
            font-weight: 700;
        }

        .receipt-footer__name span { font-weight: 700; }

        .receipt-footer__address {
            margin: 1mm 0 0;
            color: #9ca3af;
            font-size: 8pt;
        }

        .receipt-footer__contact { text-align: right; }

        .receipt-footer__phone {
            margin: 0;
            color: var(--receipt-navy);
            font-size: 14pt;
            font-weight: 700;
        }

        .receipt-footer__email {
            margin: 0.5mm 0 0;
            color: var(--receipt-navy);
            font-size: 9pt;
            font-weight: 700;
        }

        @media print {
            html, body {
                width: var(--a4-w);
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .no-print { display: none !important; }

            html, body {
                width: var(--a4-w) !important;
                height: var(--a4-h) !important;
                overflow: hidden !important;
            }

            .receipt-page,
            .receipt-screen-wrap,
            .receipt-screen-scale {
                width: var(--a4-w);
                height: var(--a4-h);
                max-width: var(--a4-w);
                max-height: var(--a4-h);
                margin: 0;
                overflow: hidden;
                box-shadow: none;
                page-break-after: avoid;
                page-break-inside: avoid;
            }

            .receipt-sheet {
                width: var(--a4-w);
                min-height: var(--a4-h);
            }
        }

        @media screen and (max-width: 860px) {
            body.receipt-print-standalone {
                align-items: flex-start;
                overflow-x: auto;
            }
        }
</style>
