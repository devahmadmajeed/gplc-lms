@php
    $title = 'Feedback Report — '.$assignment->displayTitle();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format($title) }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 12mm 14mm 12mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: Georgia, 'Times New Roman', serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .no-print {
            max-width: 190mm;
            margin: 10px auto 12px;
            padding: 0 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .no-print button,
        .no-print a {
            font-family: system-ui, sans-serif;
            font-size: 12px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #fff;
            text-decoration: none;
            color: #0f172a;
            font-weight: 600;
            cursor: pointer;
        }
        .no-print .primary {
            background: #0f766e;
            border-color: #0f766e;
            color: #fff;
        }
        .sheet {
            width: 186mm;
            margin: 0 auto 16px;
            background: #fff;
            padding: 10mm 10mm 12mm;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
        }
        .sheet-header {
            display: grid;
            grid-template-columns: 28mm 1fr 28mm;
            align-items: center;
            gap: 4mm;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .sheet-header__logo {
            width: 28mm;
            min-height: 22mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sheet-header__logo--left { justify-self: start; }
        .sheet-header__logo--right { justify-self: end; }
        .sheet-header__logo img {
            max-width: 100%;
            max-height: 24mm;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .sheet-header__text {
            text-align: center;
            min-width: 0;
        }
        .sheet-header__text h1 {
            margin: 0;
            font-size: 18px;
            letter-spacing: 0.02em;
        }
        .sheet-header__text p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #334155;
        }
        .meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
            font-size: 11px;
            margin-bottom: 14px;
            font-family: system-ui, sans-serif;
        }
        .meta strong { color: #0f172a; }
        .question {
            page-break-inside: avoid;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .question h2 {
            margin: 0 0 10px;
            font-size: 13px;
            font-weight: 700;
        }
        .counts {
            font-family: system-ui, sans-serif;
            font-size: 11px;
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .counts td {
            padding: 3px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .counts td:last-child {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .counts-total {
            font-family: system-ui, sans-serif;
            font-size: 10px;
            color: #64748b;
            margin: 4px 0 0;
        }
        .subject-block {
            page-break-inside: avoid;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #cbd5e1;
        }
        .subject-block h2.subject-title {
            margin: 0 0 4px;
            font-size: 15px;
            font-weight: 700;
        }
        .subject-block .subject-meta {
            margin: 0 0 12px;
            font-family: system-ui, sans-serif;
            font-size: 10px;
            color: #64748b;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            font-family: system-ui, sans-serif;
            font-size: 10px;
            margin-top: 10px;
        }
        .summary-table caption {
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            margin-bottom: 6px;
            color: #0f172a;
        }
        .summary-table th,
        .summary-table td {
            border: 1px solid #e2e8f0;
            padding: 5px 6px;
            text-align: center;
        }
        .summary-table th {
            background: #f8fafc;
            font-size: 9px;
            font-weight: 600;
            color: #334155;
        }
        .summary-table td {
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 6px;
            vertical-align: middle;
        }
        .choice-only {
            font-family: system-ui, sans-serif;
            font-size: 12px;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
        }
        .detail {
            margin-top: 10px;
            font-family: system-ui, sans-serif;
            font-size: 10px;
            width: 100%;
            border-collapse: collapse;
        }
        .detail th, .detail td {
            border: 1px solid #e2e8f0;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
        }
        .detail th {
            background: #f8fafc;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .detail-section {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .detail-section h2 {
            margin: 0 0 8px;
            font-size: 13px;
        }
        .detail-section p.note {
            margin: 0 0 8px;
            font-size: 10px;
            color: #64748b;
            font-family: system-ui, sans-serif;
        }
        @media print {
            html, body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { box-shadow: none; margin: 0; width: auto; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ route('course-feedback.reports.index', array_filter([
            'assignment_id' => $assignment->id,
            'subject_id' => $subject?->id,
            'teacher_user_id' => $teacher?->id,
            'choice' => $choice !== 'all' ? $choice : null,
        ])) }}">← Back</a>
    </div>

    <div class="sheet">
        <header class="sheet-header">
            <div class="sheet-header__logo sheet-header__logo--left">
                @if (! empty($logoLeftDataUrl))
                    <img src="{{ $logoLeftDataUrl }}" alt="">
                @endif
            </div>
            <div class="sheet-header__text">
                <h1>{{ $institute->name ?? config('app.name') }}</h1>
                <p>Course Feedback Report</p>
            </div>
            <div class="sheet-header__logo sheet-header__logo--right">
                @if (! empty($logoRightDataUrl))
                    <img src="{{ $logoRightDataUrl }}" alt="">
                @endif
            </div>
        </header>

        <div class="meta">
            <div><strong>Semester:</strong> {{ $assignment->displayTitle() }}</div>
            <div><strong>Responses:</strong> {{ $report['submission_count'] }}</div>
            @if ($subject)
                <div><strong>Subject:</strong> {{ $subject->name }}</div>
            @endif
            @if ($teacher)
                <div><strong>Teacher:</strong> {{ $teacher->name }}</div>
            @endif
            @if ($choice !== 'all')
                <div><strong>Filter:</strong> {{ $choice }} — {{ $scale[$choice] ?? $choice }}</div>
            @endif
            <div><strong>Printed:</strong> {{ now()->format('d M Y H:i') }}</div>
        </div>

        @forelse ($report['subjects'] as $subjectReport)
            @php
                $subjectDetails = $detailsBySubject->get($subjectReport->subject_id, collect())->values();
            @endphp
            <section class="subject-block">
                <h2 class="subject-title">{{ $subjectReport->subject_name }}</h2>
                <p class="subject-meta">Course responses: {{ $subjectReport->submission_count }}</p>

                <table class="summary-table">
                    <caption>Summary — {{ $subjectReport->subject_name }}</caption>
                    <thead>
                        <tr>
                            @foreach ($scale as $code => $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            @foreach ($scale as $code => $label)
                                <td>{{ (int) ($subjectReport->summary[$code] ?? 0) }}</td>
                            @endforeach
                            <td>{{ (int) $subjectReport->summary_total }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="detail-section" style="margin-top: 10px;">
                    <h2>Student responses — {{ $subjectReport->subject_name }}</h2>
                    @if ($subjectDetails->isEmpty())
                        <p class="note">No student responses for this subject.</p>
                    @else
                        <table class="detail">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Roll no.</th>
                                    <th>Teacher</th>
                                    <th>Question</th>
                                    <th>Answer</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subjectDetails as $detail)
                                    <tr>
                                        <td>{{ $detail->student_name }}</td>
                                        <td>{{ $detail->roll_no ?: '—' }}</td>
                                        <td>{{ $detail->teacher_name ?: '—' }}</td>
                                        <td>{{ $detail->question_body }}</td>
                                        <td>{{ $detail->choice }} — {{ $scale[$detail->choice] ?? $detail->choice }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </section>
        @empty
            <p class="note">No responses for this filter yet.</p>
        @endforelse



