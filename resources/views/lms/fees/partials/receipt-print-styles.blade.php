<style>
        :root {
            --receipt-navy: #0f2248;
            --receipt-red: #7b1222;
            --receipt-muted: #666666;
            --receipt-line: #0f2248;
            --receipt-label-bg: #f3f4f6;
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
            color: #1b2a4a;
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

        .receipt-print-embed {
            display: none;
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
            position: relative;
            display: flex;
            flex-direction: column;
            width: var(--a4-w);
            min-height: var(--a4-h);
            margin: 0 auto;
            padding: 16mm 20mm 18mm;
            background: #fff;
            color: var(--receipt-navy);
            font-family: Calibri, "Segoe UI", sans-serif;
            transform-origin: top left;
        }

        .receipt-watermark {
            position: absolute;
            inset: 0;
            background-repeat: no-repeat;
            background-position: center 46%;
            background-size: 95mm auto;
            opacity: 0.08;
            pointer-events: none;
        }

        .receipt-ribbon-image {
            position: absolute;
            top: 0;
            right: 0;
            width: 40mm;
            height: 40mm;
            object-fit: contain;
            object-position: top right;
            z-index: 2;
            pointer-events: none;
        }

        .receipt-ribbon {
            position: absolute;
            top: 0;
            right: 0;
            width: 32mm;
            height: 32mm;
            overflow: hidden;
            z-index: 2;
        }

        .receipt-ribbon span {
            position: absolute;
            top: 7mm;
            right: -9mm;
            width: 40mm;
            padding: 1.4mm 0;
            background: var(--receipt-red);
            color: #fff;
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-align: center;
            transform: rotate(45deg);
        }

        .receipt-header {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            gap: 8mm;
            align-items: flex-start;
            padding-right: 18mm;
        }

        .receipt-brand {
            display: flex;
            align-items: center;
            gap: 3.5mm;
            min-width: 0;
        }

        .receipt-brand__crest {
            width: 20mm;
            height: 20mm;
            object-fit: contain;
        }

        .receipt-brand__name {
            margin: 0;
            color: var(--receipt-navy);
            font-family: Georgia, "Times New Roman", serif;
            font-size: 15pt;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.1;
            white-space: nowrap;
        }

        .receipt-brand__subtitle {
            margin: 1.2mm 0 0;
            color: var(--receipt-muted);
            font-size: 8.5pt;
        }

        .receipt-office {
            flex: 0 0 auto;
            min-width: 62mm;
            text-align: right;
            color: var(--receipt-red);
            font-size: 8pt;
            line-height: 1.35;
        }

        .receipt-office p {
            margin: 0;
            white-space: nowrap;
        }

        .receipt-office__title {
            margin-bottom: 1mm !important;
            color: var(--receipt-navy);
            font-size: 10.5pt;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .receipt-title {
            position: relative;
            z-index: 1;
            margin: 7mm 0 4mm;
            padding: 2.2mm 0;
            border: 1.4pt solid var(--receipt-navy);
            color: var(--receipt-navy);
            font-family: Georgia, "Times New Roman", serif;
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-align: center;
        }

        .receipt-meta {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            gap: 8mm;
            margin: 0 0 3mm;
            font-size: 11pt;
        }

        .receipt-meta p { margin: 0; }

        .receipt-meta span { font-weight: 700; }

        .receipt-amount {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 32mm 1fr;
            width: 108mm;
            margin: 0 0 4mm auto;
            border: 1.4pt solid var(--receipt-navy);
        }

        .receipt-amount > span,
        .receipt-amount > strong {
            padding: 2mm 3mm;
            font-size: 11pt;
        }

        .receipt-amount > span {
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1.4pt solid var(--receipt-navy);
            background: var(--receipt-label-bg);
            font-weight: 700;
            letter-spacing: 0.06em;
            text-align: center;
        }

        .receipt-amount > strong {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.6mm;
            font-weight: 700;
            text-align: center;
            line-height: 1.2;
        }

        .receipt-amount__line {
            display: block;
        }

        .receipt-amount__rate {
            display: block;
            color: var(--receipt-muted);
            font-size: 8pt;
            font-weight: 600;
        }

        .receipt-details {
            position: relative;
            z-index: 1;
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 5mm;
        }

        .receipt-details th,
        .receipt-details td {
            border: 1.4pt solid var(--receipt-navy);
            padding: 2.6mm 3.2mm;
            vertical-align: middle;
            font-size: 10.5pt;
        }

        .receipt-details th {
            width: 52mm;
            background: var(--receipt-label-bg);
            font-weight: 700;
            letter-spacing: 0.03em;
            text-align: left;
        }

        .receipt-details td p {
            margin: 0;
        }

        .receipt-details td p + p {
            margin-top: 1.2mm;
        }

        .receipt-pending-row {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8mm;
            min-height: 32mm;
        }

        .receipt-pending p {
            margin: 0;
            font-size: 11pt;
        }

        .receipt-pending p + p {
            margin-top: 1.5mm;
            font-weight: 700;
        }

        .receipt-stamp {
            width: 32mm;
            height: 32mm;
            flex: 0 0 32mm;
        }

        .receipt-stamp img {
            width: 32mm;
            height: 32mm;
            object-fit: contain;
        }

        .receipt-void {
            position: relative;
            z-index: 1;
            margin: 4mm 0 0;
            color: var(--receipt-red);
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .receipt-disclaimer {
            position: relative;
            z-index: 1;
            margin: 10mm 0 0;
            color: var(--receipt-navy);
            font-size: 8.5pt;
            font-style: italic;
            line-height: 1.4;
        }

        .receipt-disclaimer a {
            color: #0563c1;
            font-style: italic;
            font-weight: 700;
            text-decoration: underline;
        }

        @media print {
            html, body {
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }

            .no-print,
            .receipt-screen-only,
            .lms-sidebar,
            .lms-top-header,
            .lms-drawer-backdrop,
            .lms-drawer-toggle,
            #lms-drawer,
            #lms-ajax-toast {
                display: none !important;
            }

            .receipt-print-embed {
                display: block !important;
            }

            body:not(.receipt-print-standalone) .flex.min-h-screen,
            body:not(.receipt-print-standalone) main,
            body:not(.receipt-print-standalone) main > div {
                display: block !important;
                width: auto !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .receipt-page,
            .receipt-screen-wrap,
            .receipt-screen-scale {
                width: var(--a4-w);
                height: auto !important;
                max-width: var(--a4-w);
                max-height: none !important;
                min-height: 0 !important;
                margin: 0;
                overflow: visible;
                box-shadow: none;
                page-break-after: avoid;
                page-break-inside: avoid;
            }

            .receipt-sheet {
                width: var(--a4-w);
                min-height: 0 !important;
                height: auto;
            }
        }

        @media screen and (max-width: 860px) {
            body.receipt-print-standalone {
                align-items: flex-start;
                overflow-x: auto;
            }
        }
</style>
