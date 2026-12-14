<style>

        :root {
            --ink: #1a1f2e;
            --muted: #5c6478;
            --line: #d8dce6;
            --line-dark: #1a1f2e;
            --paper: #fff;
            --panel: #f4f5f8;
            --radius: 8px;
            --a4-w: 210mm;
            --a4-h: 297mm;
            --sheet-pad-x: 12mm;
            --sheet-pad-y: 10mm;
            --receipt-wm-width: 98%;
            --receipt-wm-max-height: 98%;
            --receipt-wm-opacity: 0.32;
            --receipt-screen-scale: 0.72;
        }
        .section-box {
            border: 1px solid var(--line);
            border-radius: var(--radius);
        }
        * { box-sizing: border-box; }
        .receipt-sheet,
        .receipt-sheet * {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
        @page {
            size: A4 portrait;
            margin: 0;
        }

        body.receipt-print-standalone {
            margin: 0;
            padding: 2rem 1rem 3rem;
            color: var(--ink);
            background: #dfe2e8;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body.receipt-print-standalone .no-print {
            width: var(--a4-w);
            max-width: var(--a4-w);
            margin: 0 auto 1.25rem;
            display: flex;
            justify-content: flex-end;
        }
        body.receipt-print-standalone .no-print button {
            border: 1px solid #c9cdd6;
            border-radius: 6px;
            background: var(--paper);
            color: var(--ink);
            padding: 0.6rem 1.5rem;
            font: inherit;
            font-size: 0.8125rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 1px 3px rgb(20 24 32 / 0.08);
            transition: background 0.15s, border-color 0.15s;
        }
        body.receipt-print-standalone .no-print button:hover {
            background: #f7f8fa;
            border-color: #c5cad6;
        }
        .receipt-page {
            width: var(--a4-w);
            max-width: var(--a4-w);
            margin: 0 auto;
        }
        .receipt-sheet {
            position: relative;
            display: flex;
            flex-direction: column;
            width: var(--a4-w);
            height: var(--a4-h);
            min-height: var(--a4-h);
            max-height: var(--a4-h);
            background: var(--paper);
            color: #000;
            padding: var(--sheet-pad-y) var(--sheet-pad-x);
            border-radius: 0;
            box-shadow: inset 0 0 0 1px #000;
            overflow: hidden;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .receipt-body {
            flex: 0 0 auto;
            position: relative;
            z-index: 2;
        }
        .receipt-header,
        .receipt-logos,
        .logo-left,
        .logo-right {
            position: relative;
            z-index: 2;
        }

        /* Header — A4 print layout */
        .receipt-header {
            margin-bottom: 2.5mm;
        }
        .receipt-logos {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr) minmax(0, 1fr);
            align-items: center;
            gap: 1rem 1.25rem;
            min-height: 28mm;
            margin-bottom: 2.5mm;
        }
        .logo-left,
        .logo-right {
            display: flex;
            align-items: center;
            min-width: 0;
        }
        .logo-left { justify-content: flex-start; }
        .logo-right { justify-content: flex-end; }
        .receipt-institute-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-width: 0;
            padding: 0 0.35rem;
        }
        .receipt-institute-name {
            margin: 0;
            font-size: 11pt;
            font-weight: 700;
            line-height: 1.35;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #000;
        }
        .logo-left img,
        .logo-right img {
            display: block;
            max-height: 28mm;
            max-width: 100%;
            width: auto;
            object-fit: contain;
        }
        .receipt-title-wrap {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5mm;
        }
        .receipt-title-rule {
            flex: 1;
            height: 1px;
            background: linear-gradient(to var(--dir, right), transparent, #ccc, transparent);
        }
        .receipt-title-rule--left { --dir: right; }
        .receipt-title-rule--right { --dir: left; }
        .receipt-title {
            flex-shrink: 0;
            text-align: center;
        }
        .receipt-title h1 {
            margin: 0 0 2.5mm;
            font-size: 12pt;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #000;
        }
        .receipt-title h1::after {
            content: '';
            display: block;
            width: 2.5rem;
            height: 2px;
            margin: 0.75rem auto 0;
            background: #000;
        }
        .receipt-subhead {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 3.5mm;
            margin-top: 1mm;
            padding: 3mm 3.5mm;
            font-size: 9pt;
            background: #f4f5f8;
            border: 1px solid #000;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .receipt-subhead__part {
            display: inline-flex;
            align-items: baseline;
            gap: 0.4rem;
            margin: 0;
        }
        .receipt-subhead__part .lbl {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #000;
        }
        .receipt-subhead__part .val {
            font-weight: 700;
            color: #000;
        }

        /* Meta */
        .meta-panel {
            margin-bottom: 4mm;
            padding: 3mm 4mm;
            background: #f4f5f8;
            border: 1px solid #000;
            border-left: 2px solid #000;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2mm 4mm;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .meta-item--offset {
            padding-left: 13mm;
        }
        .meta-item .lbl {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #000;
        }
        .meta-item .val {
            font-size: 9.5pt;
            line-height: 1.4;
            font-weight: 700;
            color: #000;
        }
        .meta-item.class-line .val {
            white-space: nowrap;
        }

        /* Section */
        .section-heading {
            margin: 0 0 2.5mm;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #000;
        }

        /* Payment section */
        .payment-section {
            position: relative;
            margin-top: 1mm;
            padding: 3.5mm 4mm 3mm;
            background: transparent;
            border: 1px solid #000;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .payment-watermark {
            position: absolute;
            inset: 0;
            z-index: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            pointer-events: none;
        }
        .payment-watermark img {
            width: var(--receipt-wm-width);
            max-width: var(--receipt-wm-width);
            max-height: var(--receipt-wm-max-height);
            height: auto;
            object-fit: contain;
            opacity: var(--receipt-wm-opacity);
        }
        .payment-section > *:not(.payment-watermark) {
            position: relative;
            z-index: 1;
        }
        .table-watermark-wrap {
            position: relative;
            margin-top: 0;
        }
        .receipt-watermark-zone {
            position: relative;
            flex: 0 0 auto;
            z-index: 1;
        }
        /* Stamp / Generated by — vertically centered on print only */
        .receipt-signature-band {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }
        .receipt-signatures {
            margin: 0;
            padding: 0;
            width: 100%;
            flex-shrink: 0;
            background: transparent;
        }
        table.lines {
            position: relative;
            z-index: 1;
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
            font-variant-numeric: tabular-nums;
            font-size: 9pt;
            line-height: 1.4;
            font-weight: 600;
            color: #000;
        }
        table.lines th,
        table.lines td {
            border: none;
            border-bottom: 1px solid #d8dce6;
            padding: 1mm 0.75mm;
            vertical-align: middle;
            background: transparent;
            color: #000;
            font-weight: 600;
        }
        table.lines thead th {
            border-bottom: 1px solid #d8dce6;
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #000;
            text-align: left;
            padding-top: 0;
            padding-bottom: 1mm;
        }
        table.lines thead th.amount {
            text-align: right;
            width: 28%;
        }
        table.lines tbody tr:nth-child(even) td {
            background: transparent;
        }
        table.lines tbody td.amount,
        table.lines tfoot td.amount {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
            color: var(--ink);
        }
        table.lines tfoot td {
            border-top: 1.5px solid #000;
            border-bottom: none;
            font-weight: 700;
            padding-top: 1.5mm;
            padding-bottom: 0;
            background: transparent !important;
        }
        table.lines tfoot td.label {
            text-align: right;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            font-size: 10pt;
            font-weight: 700;
            color: #000;
        }
        table.lines tfoot td.amount {
            font-size: 10pt;
            font-weight: 700;
            color: #000;
        }

        /* Summary */
        .summary-strip {
            position: relative;
            z-index: 1;
            width: 70%;
            max-width: 70%;
            margin-top: 4.5mm;
            margin-left: 0;
            margin-right: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            padding: 3.5mm 4mm;
            background: transparent;
            border: 1px solid #000;
            border-radius: 4px;
            box-sizing: border-box;
            font-variant-numeric: tabular-nums;
        }
        .summary-strip__label {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #000;
        }
        .summary-strip__amount {
            font-size: 10pt;
            font-weight: 700;
            white-space: nowrap;
            color: #000;
        }

        .void {
            margin-top: 2mm;
            padding: 1.5mm 2mm;
            border: 1px solid #000;
            border-radius: 4px;
            font-weight: 600;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #000;
        }
        .notes {
            margin-top: 0.75rem;
            padding: 0.65rem 0.85rem;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background: var(--panel);
            font-size: 0.8125rem;
            font-weight: 600;
            color: #000;
        }
        .notes strong {
            color: var(--ink);
            font-weight: 700;
        }

        .receipt-footer-main {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4mm;
            align-items: end;
            padding: 0;
            border: none;
            border-radius: 0;
            background: transparent;
        }
        .footer-block .caption {
            margin: 0 0 0.45rem;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #000;
        }
        .footer-block .name {
            margin: 0;
            font-size: 10pt;
            font-weight: 700;
            color: #000;
        }
        .footer-block.right { text-align: right; }
        .footer-block .stamp { margin-bottom: 0.65rem; }
        .footer-block .stamp img {
            max-height: 16mm;
            max-width: 40mm;
            width: auto;
            object-fit: contain;
        }
        .footer-block .sign-line {
            display: inline-block;
            min-width: 48mm;
            max-width: 100%;
            border-top: 1px solid #000;
            padding-top: 1.5mm;
            font-size: 7.5pt;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #000;
        }

        /* Footer (disclaimer + contact pinned to bottom) */
        .receipt-footer {
            margin-top: 0;
            flex-shrink: 0;
            padding-top: 0;
            position: relative;
            z-index: 1;
        }
        .receipt-disclaimer {
            margin: 0;
            padding: 2.5mm 3mm;
            border: 1px solid #d8dce6;
            border-radius: 4px;
            background: #fff;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            gap: 0.55rem;
            font-size: 9pt;
            line-height: 1.45;
            font-weight: 700;
            color: #000;
            text-align: center;
        }
        .receipt-disclaimer__icon {
            flex-shrink: 0;
            width: 11px;
            height: 11px;
            margin-top: 2px;
            color: #000;
        }
        .receipt-disclaimer__text {
            margin: 0;
            max-width: 34rem;
        }
        .receipt-disclaimer__text strong {
            font-weight: 700;
            color: var(--ink);
        }
        .receipt-contact,
        .receipt-contact .print-contact {
            margin-top: 2mm;
            padding-top: 2mm;
            border-top: 1px solid #d8dce6;
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            gap: 0.4rem 0.65rem;
            font-size: 8pt;
            line-height: 1.4;
            font-weight: 600;
            color: #000;
            text-align: center;
        }
        .receipt-contact .print-contact {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
            width: 100%;
        }
        .receipt-contact__item,
        .print-contact__item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .receipt-contact__icon,
        .print-contact__icon {
            flex-shrink: 0;
            width: 9px;
            height: 9px;
            color: #000;
        }
        .receipt-contact__sep,
        .print-contact__sep {
            color: #64748b;
            user-select: none;
        }
        .receipt-contact a,
        .print-contact a {
            color: inherit;
            text-decoration: none;
        }

        /* Screen: /print page = fluid prominent layout; A4 only when printing */
        @media screen {
            html:has(body.receipt-print-standalone) {
                background: #e8eaef;
            }

            body.receipt-print-standalone {
                margin: 0;
                padding: 1.25rem 1rem 2.5rem;
                display: flex;
                flex-direction: column;
                align-items: center;
                min-height: 100vh;
                overflow-x: hidden;
                background: #e8eaef;
            }

            .lms-receipt-preview-host {
                display: block;
                width: 100%;
                padding: 0.5rem 0 1.5rem;
                background: #dfe2e8;
                border-radius: 1rem;
                text-align: center;
            }

            body.receipt-print-standalone .no-print {
                width: min(calc(56rem * var(--receipt-screen-scale)), calc((100vw - 2rem) * var(--receipt-screen-scale)));
                max-width: calc(56rem * var(--receipt-screen-scale));
                margin: 0 auto 1rem;
                padding: 0;
                display: flex;
                justify-content: flex-end;
            }

            body.receipt-print-standalone .no-print button {
                padding: 0.75rem 1.75rem;
                font-size: 0.9375rem;
                font-weight: 600;
            }

            body.receipt-print-standalone .receipt-screen-wrap,
            body.receipt-print-standalone .receipt-screen-scale,
            body.receipt-print-standalone .receipt-page {
                width: min(56rem, calc(100vw - 2rem));
                max-width: 56rem;
                height: auto;
                margin: 0 auto;
            }

            body.receipt-print-standalone .receipt-screen-wrap {
                overflow: visible;
                text-align: left;
                zoom: var(--receipt-screen-scale);
            }

            .lms-receipt-preview-host .receipt-screen-wrap {
                width: var(--a4-w);
                margin: 0 auto;
                overflow: visible;
                text-align: left;
            }

            .receipt-screen-scale {
                width: var(--a4-w);
            }

            body.receipt-print-standalone .receipt-sheet {
                display: block;
                width: 100%;
                height: auto;
                min-height: 0;
                max-height: none;
                padding: 1.75rem 2rem 1.5rem;
                overflow: visible;
                border-radius: 0.75rem;
                box-shadow:
                    0 4px 24px rgb(0 0 0 / 0.1),
                    0 16px 48px rgb(0 0 0 / 0.08);
            }

            body.receipt-print-standalone .receipt-header {
                margin-bottom: 1.25rem;
            }

            body.receipt-print-standalone .receipt-logos {
                gap: 1rem 1.5rem;
                min-height: 0;
                margin-bottom: 1.25rem;
            }

            body.receipt-print-standalone .logo-left img,
            body.receipt-print-standalone .logo-right img {
                max-height: 5.5rem;
            }

            body.receipt-print-standalone .receipt-institute-name {
                font-size: 1.35rem;
            }

            body.receipt-print-standalone .receipt-title h1 {
                font-size: 1.5rem;
                margin-bottom: 0.5rem;
            }

            body.receipt-print-standalone .receipt-title h1::after {
                width: 3.5rem;
                height: 3px;
                margin-top: 0.5rem;
            }

            body.receipt-print-standalone .receipt-subhead {
                padding: 0.85rem 1rem;
                font-size: 1rem;
                background: #f0f2f6;
                border-width: 2px;
            }

            body.receipt-print-standalone .receipt-subhead__part .lbl {
                font-size: 0.7rem;
            }

            body.receipt-print-standalone .meta-panel {
                margin-bottom: 1.25rem;
                padding: 1rem 1.15rem;
                background: #f0f2f6;
                border-width: 2px;
            }

            body.receipt-print-standalone .meta-item .lbl {
                font-size: 0.7rem;
            }

            body.receipt-print-standalone .meta-item .val {
                font-size: 1.05rem;
            }

            body.receipt-print-standalone .meta-item--offset {
                padding-left: 0;
            }

            body.receipt-print-standalone .payment-section {
                margin-top: 0;
                padding: 1rem 1.15rem 0.85rem;
                border-width: 2px;
            }

            body.receipt-print-standalone .section-heading {
                font-size: 0.8rem;
                margin-bottom: 0.65rem;
            }

            body.receipt-print-standalone table.lines {
                font-size: 1rem;
            }

            body.receipt-print-standalone table.lines thead th {
                font-size: 0.7rem;
                padding-bottom: 0.5rem;
            }

            body.receipt-print-standalone table.lines th,
            body.receipt-print-standalone table.lines td {
                padding: 0.55rem 0.35rem;
            }

            body.receipt-print-standalone table.lines tfoot td,
            body.receipt-print-standalone table.lines tfoot td.label {
                font-size: 1.1rem;
                padding-top: 0.75rem;
            }

            body.receipt-print-standalone .summary-strip {
                width: 70%;
                max-width: 70%;
                margin-top: 1.25rem;
                padding: 1rem 1.15rem;
                border-width: 2px;
            }

            body.receipt-print-standalone .summary-strip__amount {
                font-size: 1.15rem;
            }

            body.receipt-print-standalone .receipt-signature-band {
                display: block;
                padding: 1.25rem 0 0.75rem;
            }

            body.receipt-print-standalone .footer-block .caption {
                font-size: 0.8rem;
            }

            body.receipt-print-standalone .footer-block .name {
                font-size: 1.05rem;
            }

            body.receipt-print-standalone .footer-block .stamp img {
                max-height: 4.5rem;
            }

            body.receipt-print-standalone .receipt-disclaimer {
                padding: 0.85rem 1rem;
                font-size: 0.95rem;
                border-width: 2px;
            }

            body.receipt-print-standalone .receipt-contact {
                margin-top: 0.85rem;
                padding-top: 0.85rem;
                font-size: 0.875rem;
                flex-wrap: wrap;
            }
        }

        @media print {
            html, body {
                width: var(--a4-w);
                height: auto;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                color: #000;
            }
            .no-print { display: none !important; }
            .receipt-screen-wrap {
                width: var(--a4-w) !important;
                max-width: var(--a4-w);
                height: auto !important;
                margin: 0;
                overflow: visible !important;
                zoom: 1 !important;
            }
            .receipt-screen-scale {
                width: var(--a4-w);
            }
            .receipt-page {
                width: var(--a4-w);
                max-width: var(--a4-w);
                height: var(--a4-h);
                margin: 0;
            }
            .receipt-sheet {
                display: flex !important;
                flex-direction: column !important;
                width: var(--a4-w);
                height: var(--a4-h);
                min-height: var(--a4-h);
                max-height: var(--a4-h);
                padding: var(--sheet-pad-y) var(--sheet-pad-x);
                border-radius: 0 !important;
                box-shadow: inset 0 0 0 1px #000;
                background: #fff;
                overflow: visible;
                page-break-after: avoid;
                page-break-inside: avoid;
                break-inside: avoid-page;
            }
            .receipt-signature-band {
                flex: 1 1 auto !important;
                min-height: 0;
                display: flex !important;
                align-items: center;
                justify-content: center;
                padding: 0 !important;
            }
            .receipt-header { margin-bottom: 2.5mm !important; }
            .receipt-logos {
                gap: 1rem 1.25rem !important;
                min-height: 28mm !important;
                margin-bottom: 2.5mm !important;
            }
            .logo-left img,
            .logo-right img { max-height: 28mm !important; }
            .summary-strip {
                width: 70% !important;
                max-width: 70% !important;
                margin-top: 4.5mm !important;
                padding: 3.5mm 4mm !important;
            }
            .meta-panel { margin-bottom: 4mm !important; padding: 3mm 4mm !important; }
            .meta-item--offset { padding-left: 13mm !important; }
            .payment-section { margin-top: 1mm !important; padding: 3.5mm 4mm 3mm !important; }
            .receipt-body { flex-shrink: 0; }
            .receipt-watermark-zone { flex: 0 0 auto; }
            .receipt-footer {
                page-break-inside: avoid;
                break-inside: avoid-page;
            }
            .receipt-disclaimer,
            .receipt-contact {
                page-break-inside: avoid;
                break-inside: avoid-page;
            }
            body:not(.receipt-print-standalone) aside,
            body:not(.receipt-print-standalone) header,
            body:not(.receipt-print-standalone) .no-print {
                display: none !important;
            }
            body:not(.receipt-print-standalone) .flex.min-h-screen {
                display: block !important;
            }
            body:not(.receipt-print-standalone) main {
                margin: 0 !important;
                padding: 0 !important;
                max-width: none !important;
            }
            .lms-receipt-preview-host {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                background: #fff !important;
            }
        }

    @include('lms.partials.print-screen-padding', ['wrap' => false])
</style>
