@php
    $pageMarginVerticalMm = 10;
    $pageMarginSideMm = 10;
    $pageWidthMm = 210 - ($pageMarginSideMm * 2);
    $pageHeightMm = 297 - ($pageMarginVerticalMm * 2);
    $headerLogoMm = 26;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Enrollment slip — '.$student->full_name) }}</title>
    @include('partials.poppins-font')
    <style>
        :root {
            --ink: #0f172a;
            --ink-soft: #334155;
            --muted: #64748b;
            --line: #e2e8f0;
            --line-strong: #cbd5e1;
            --paper: #ffffff;
            --surface: #f8fafc;
            --accent: #1e3a8a;
            --accent-soft: #eff6ff;
            --accent-mid: #dbeafe;
            --accent-dark: #1e40af;
            --success-soft: #ecfdf5;
            --success-ink: #065f46;
            --radius-lg: 14px;
            --radius-md: 10px;
            --shadow: 0 18px 45px rgb(15 23 42 / 0.10);
        }

        @page {
            size: A4 portrait;
            margin: {{ $pageMarginVerticalMm }}mm {{ $pageMarginSideMm }}mm;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: linear-gradient(180deg, #eef2ff 0%, #e2e8f0 100%);
            min-height: 100%;
        }

        body {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            color: var(--ink);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .screen-bar {
            width: min(100%, calc({{ $pageWidthMm }}mm + 2rem));
            margin: 0 auto;
            padding: 1rem 1rem 0.75rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .screen-bar__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .screen-bar button,
        .screen-bar a {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font: inherit;
            font-size: 0.8125rem;
            font-weight: 600;
            padding: 0.55rem 0.95rem;
            border-radius: 999px;
            border: 1px solid var(--line-strong);
            background: var(--paper);
            color: var(--ink);
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 1px 2px rgb(15 23 42 / 0.06);
            transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }

        .screen-bar button:hover,
        .screen-bar a:hover {
            background: var(--surface);
            border-color: #94a3b8;
        }

        .screen-bar .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .screen-bar .btn-primary:hover {
            background: var(--accent-dark);
            border-color: var(--accent-dark);
        }

        .screen-flash {
            width: min(100%, {{ $pageWidthMm }}mm);
            margin: 0 auto 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: var(--radius-md);
            background: var(--success-soft);
            border: 1px solid #6ee7b7;
            color: var(--success-ink);
            font-size: 0.8125rem;
            line-height: 1.45;
        }

        .slip {
            width: {{ $pageWidthMm }}mm;
            min-height: {{ $pageHeightMm }}mm;
            margin: 0 auto 1.5rem;
            background: var(--paper);
            border-radius: 18px;
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
        }

        .slip__accent {
            height: 5mm;
            background: linear-gradient(90deg, #1e3a8a 0%, #2563eb 50%, #1e3a8a 100%);
        }

        .slip__inner {
            padding: 7mm 10mm 10mm;
        }

        .slip-header {
            display: grid;
            grid-template-columns: {{ $headerLogoMm }}mm 1fr {{ $headerLogoMm }}mm;
            align-items: center;
            gap: 3mm;
            margin-bottom: 5mm;
        }

        .slip-header__logo {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: {{ $headerLogoMm }}mm;
        }

        .slip-header__logo--right {
            justify-self: end;
        }

        .slip-header__logo img {
            max-width: 100%;
            max-height: {{ $headerLogoMm }}mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        .slip-header__text {
            text-align: center;
            padding: 0 2mm;
        }

        .slip-header__text .institute {
            margin: 0;
            font-size: 17pt;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: 0.02em;
            color: var(--ink);
        }

        .slip-header__text .subtitle {
            margin: 1.5mm 0 0;
            font-size: 10.5pt;
            font-weight: 500;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .title-band {
            display: flex;
            align-items: center;
            gap: 3mm;
            margin: 0 0 6mm;
        }

        .title-band__line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--line-strong), transparent);
        }

        .title-band__label {
            flex: 0 0 auto;
            padding: 1.2mm 4mm;
            border-radius: 999px;
            background: var(--accent-soft);
            border: 1px solid var(--accent-mid);
            color: var(--accent-dark);
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .info-card__label,
        .credential__label {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .info-card__label {
            display: block;
            margin-bottom: 1.5mm;
        }

        .info-card__value,
        .credential__value {
            font-size: 12pt;
            font-weight: 700;
            line-height: 1.35;
            color: var(--ink);
            word-break: break-word;
        }

        .credential__value {
            word-break: break-all;
        }

        .info-card__value {
            display: block;
        }

        .credential__value--mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            letter-spacing: 0.02em;
        }

        .credential__value--link {
            color: var(--accent-dark);
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4mm;
            margin-bottom: 5mm;
        }

        .info-card {
            padding: 4.5mm 5mm;
            border-radius: var(--radius-md);
            background: var(--surface);
            border: 1px solid var(--line);
        }

        .portal {
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid #bfdbfe;
            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        }

        .portal__head {
            padding: 4mm 6mm;
            background: linear-gradient(90deg, #1e3a8a 0%, #2563eb 100%);
            color: #fff;
        }

        .portal__head-title {
            margin: 0;
            font-size: 10pt;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .portal__head-sub {
            margin: 1mm 0 0;
            font-size: 8pt;
            font-weight: 400;
            opacity: 0.88;
        }

        .portal__body {
            padding: 5mm 6mm 6mm;
        }

        .credential {
            display: grid;
            grid-template-columns: 28mm 1fr;
            gap: 3mm;
            align-items: center;
            padding: 3mm 0;
            border-bottom: 1px solid var(--line);
        }

        .credential:last-of-type {
            border-bottom: none;
            padding-bottom: 0;
        }

        .portal__note {
            margin: 4mm 0 0;
            padding: 3mm 4mm;
            border-radius: 8px;
            background: var(--accent-soft);
            font-size: 8pt;
            line-height: 1.5;
            color: var(--ink-soft);
        }

        .qr-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5mm;
            margin-top: 6mm;
        }

        .qr-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 4mm 3mm;
            border-radius: var(--radius-md);
            border: 1px solid var(--line);
            background: var(--surface);
            text-align: center;
        }

        .qr-card img {
            width: 28mm;
            height: 28mm;
            object-fit: contain;
            border-radius: 4px;
            background: #fff;
        }

        .qr-card__label {
            margin: 2.5mm 0 0;
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--ink-soft);
        }

        .slip-footer {
            margin-top: 6mm;
            padding-top: 3mm;
            border-top: 1px solid var(--line-strong);
        }

        .print-contact {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.4rem 0.65rem;
            font-size: 8pt;
            line-height: 1.4;
            font-weight: 600;
            color: var(--ink);
            text-align: center;
        }

        .print-contact a {
            color: inherit;
            text-decoration: none;
        }

        .print-contact__item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .print-contact__icon {
            flex-shrink: 0;
            width: 9px;
            height: 9px;
        }

        .print-contact__sep {
            color: var(--muted);
        }

        @media print {
            html, body {
                background: #fff;
            }

            .screen-bar,
            .screen-flash {
                display: none !important;
            }

            .slip {
                width: 100%;
                min-height: auto;
                margin: 0;
                border-radius: 0;
                box-shadow: none;
            }
        }

        @media (max-width: 720px) {
            .slip {
                width: calc(100% - 1.5rem);
                min-height: auto;
                border-radius: 14px;
            }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="screen-bar no-print">
        <strong style="font-size:0.875rem;color:var(--ink-soft);">Enrollment slip preview</strong>
        <div class="screen-bar__actions">
            <button type="button" class="btn-primary" onclick="window.print()">Print</button>
            <a href="{{ route('students.edit', $student) }}">Add full details</a>
            <a href="{{ route('students.show', $student) }}">Open profile</a>
            <a href="{{ route('students.index') }}">Back to list</a>
        </div>
    </div>

    @if (session('status'))
        <div class="screen-flash no-print">{{ session('status') }}</div>
    @endif

    <article class="slip">
        <div class="slip__accent" aria-hidden="true"></div>

        <div class="slip__inner">
            <header class="slip-header">
                <div class="slip-header__logo">
                    @if (! empty($logoLeftDataUrl))
                        <img src="{{ $logoLeftDataUrl }}" alt="">
                    @endif
                </div>
                <div class="slip-header__text">
                    <p class="institute">{{ $instituteName }}</p>
                    <p class="subtitle">Admission Enrollment Slip</p>
                </div>
                <div class="slip-header__logo slip-header__logo--right">
                    @if (! empty($logoRightDataUrl))
                        <img src="{{ $logoRightDataUrl }}" alt="">
                    @endif
                </div>
            </header>

            <div class="title-band" aria-hidden="true">
                <span class="title-band__line"></span>
                <span class="title-band__label">New admission</span>
                <span class="title-band__line"></span>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <span class="info-card__label">Name</span>
                    <span class="info-card__value">{{ $student->full_name }}</span>
                </div>
                <div class="info-card">
                    <span class="info-card__label">Roll no.</span>
                    <span class="info-card__value">{{ $rollDisplay }}</span>
                </div>
                <div class="info-card">
                    <span class="info-card__label">Father name</span>
                    <span class="info-card__value">{{ $student->father_name }}</span>
                </div>
                <div class="info-card">
                    <span class="info-card__label">Section</span>
                    <span class="info-card__value">{{ $batchLabel }}</span>
                </div>
            </div>

            @if ($portalUrl && $rollDisplay && $portalPassword)
                <section class="portal">
                    <div class="portal__head">
                        <p class="portal__head-title">Student LMS portal</p>
                        <p class="portal__head-sub">Use these credentials to sign in online</p>
                    </div>
                    <div class="portal__body">
                        <div class="credential">
                            <span class="credential__label">Portal link</span>
                            <span class="credential__value credential__value--link">{{ $portalUrl }}</span>
                        </div>
                        <div class="credential">
                            <span class="credential__label">Roll no.</span>
                            <span class="credential__value credential__value--mono">{{ $rollDisplay }}</span>
                        </div>
                        <div class="credential">
                            <span class="credential__label">Password</span>
                            <span class="credential__value credential__value--mono">{{ $portalPassword }}</span>
                        </div>
                        <p class="portal__note">
                            Sign in using the roll number ({{ \App\Support\StudentRoll::prefix() }} prefix optional) and password above.
                            Share these details securely with the student.
                        </p>
                    </div>
                </section>
            @endif

            @if (! empty($lmsQrDataUrl) || ! empty($whatsappQrDataUrl))
                <div class="qr-row">
                    @if (! empty($lmsQrDataUrl))
                        <div class="qr-card">
                            <img src="{{ $lmsQrDataUrl }}" alt="LMS QR code">
                            <p class="qr-card__label">LMS QR Code</p>
                        </div>
                    @endif
                    @if (! empty($whatsappQrDataUrl))
                        <div class="qr-card">
                            <img src="{{ $whatsappQrDataUrl }}" alt="WhatsApp channel QR code">
                            <p class="qr-card__label">WhatsApp Channel QR</p>
                        </div>
                    @endif
                </div>
            @endif

            <footer class="slip-footer">
                @include('lms.partials.print-contact-footer', ['contact' => $contactFooter ?? null])
            </footer>
        </div>
    </article>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 350);
        });
    </script>
</body>
</html>
