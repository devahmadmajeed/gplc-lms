<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Student Report Card — '.$student->full_name) }}</title>
    @include('partials.poppins-font')
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        :root {
            --border: #0f172a;
            --header-bg: #e2e8f0;
            --text: #0f172a;
            --muted: #475569;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 10mm 12mm 12mm;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
            color: var(--text);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .report-title {
            margin: 0 0 16px;
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.04em;
            text-align: center;
            text-transform: uppercase;
        }
        .header-block {
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 3px solid var(--border);
        }
        .logo-slot {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 14px;
        }
        .logo-slot img {
            display: block;
            margin: 0 auto;
            max-height: 100px;
            max-width: min(280px, 70%);
            object-fit: contain;
        }
        .logo-slot .fallback {
            width: 96px;
            height: 96px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px dashed var(--border);
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            color: var(--muted);
            padding: 8px;
        }
        .student-bar {
            display: flex;
            flex-direction: column;
            gap: 3px;
            width: 100%;
            text-align: center;
            font-size: 14px;
            line-height: 1.35;
        }
        .student-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 0;
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .student-item {
            display: inline;
            font-weight: 700;
        }
        .student-item .lbl {
            font-weight: 700;
            color: var(--muted);
        }
        .student-item .val {
            font-weight: 800;
            color: var(--text);
        }
        .student-sep {
            margin: 0 12px;
            font-weight: 400;
            color: #94a3b8;
        }
        .subject-block {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .subject-name {
            margin: 0 0 10px;
            font-size: 15px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            border-left: 5px solid var(--border);
            padding-left: 10px;
        }
        .sub-label {
            margin: 12px 0 6px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
        }
        .grade-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .grade-table col.col-task { width: 50%; }
        .grade-table col.col-result { width: 50%; }
        .grade-table th,
        .grade-table td {
            border: 1.5px solid var(--border);
            padding: 10px 12px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .grade-table thead th {
            background: var(--header-bg);
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .grade-table tbody td {
            font-size: 14px;
            font-weight: 700;
        }
        .grade-table tbody td.col-result {
            text-align: right;
            font-size: 15px;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .grade-table tbody td.col-result .grade-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 6px;
            font-weight: 800;
        }
        .grade-pass { background: #d1fae5; color: #065f46; }
        .grade-fail { background: #fee2e2; color: #991b1b; }
        .grade-merit { background: #e0f2fe; color: #075985; }
        .grade-distinction { background: #ede9fe; color: #5b21b6; }
        .grade-pending { background: #fef3c7; color: #92400e; }
        .empty-note {
            margin: 0 0 10px;
            font-size: 12px;
            color: var(--muted);
            font-style: italic;
        }
        .no-print {
            margin-bottom: 14px;
            display: flex;
            gap: 8px;
        }
        .no-print button,
        .no-print a {
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #fff;
            cursor: pointer;
            text-decoration: none;
            color: var(--text);
        }
        .no-print .primary {
            background: var(--border);
            color: #fff;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
    @include('lms.partials.print-screen-padding')
</head>
<body>
    <div class="no-print">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ route('student.grades') }}">Back to grades</a>
    </div>

    <h1 class="report-title">Student Report Card</h1>

    <header class="header-block">
        <div class="logo-slot">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="">
            @else
                <div class="fallback">Logo</div>
            @endif
        </div>
        <div class="student-bar">
            <p class="student-row">
                <span class="student-item"><span class="lbl">Name:</span> <span class="val">{{ $student->full_name }}</span></span>
                <span class="student-sep">|</span>
                <span class="student-item"><span class="lbl">Father name:</span> <span class="val">{{ $student->father_name ?? '—' }}</span></span>
                <span class="student-sep">|</span>
                <span class="student-item"><span class="lbl">Roll no.:</span> <span class="val">{{ $rollDisplay }}</span></span>
            </p>
            <p class="student-row">
                <span class="student-item"><span class="lbl">Class:</span> <span class="val">{{ $batch->displayLabel() }}</span></span>
                <span class="student-sep">|</span>
                <span class="student-item"><span class="lbl">Print date:</span> <span class="val">{{ now()->timezone(\App\Support\LmsDueDate::timezone())->displayDate() }}</span></span>
            </p>
        </div>
    </header>

    @forelse ($gradesBySubject as $block)
        <section class="subject-block">
            <h2 class="subject-name">{{ $block->name }}</h2>

            <p class="sub-label">Assignments</p>
            @if ($block->assignment_rows->isEmpty())
                <p class="empty-note">No assignments.</p>
            @else
                <table class="grade-table">
                    <colgroup>
                        <col class="col-task">
                        <col class="col-result">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th class="col-result">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($block->assignment_rows as $row)
                            @php
                                $a = $row->gradable;
                                $sub = $row->submission;
                                $grade = $a ? $a->formatSubmissionGrade($sub) : null;
                                $pfmdKey = $a ? \App\Support\GradeResultPresentation::labelFromAssignment($a, $sub) : null;
                                $display = $grade ?? ($sub?->submitted_at ? 'Pending' : '—');
                                $badgeClass = $display === 'Pending' ? 'grade-pending' : \App\Support\GradeResultPresentation::printClassFor($pfmdKey);
                            @endphp
                            <tr>
                                <td>{{ $a?->title ?? '—' }}</td>
                                <td class="col-result"><span class="grade-badge {{ $badgeClass }}">{{ $display }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <p class="sub-label">Quizzes</p>
            @if ($block->quiz_rows->isEmpty())
                <p class="empty-note">No quizzes.</p>
            @else
                <table class="grade-table">
                    <colgroup>
                        <col class="col-task">
                        <col class="col-result">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th class="col-result">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($block->quiz_rows as $row)
                            @php
                                $q = $row->gradable;
                                $sub = $row->submission;
                                $grade = $q ? $q->formatSubmissionGrade($sub) : null;
                                $pfmdKey = $q ? \App\Support\GradeResultPresentation::labelFromQuiz($q, $sub) : null;
                                $display = $grade ?? ($sub?->submitted_at ? 'Pending' : '—');
                                $badgeClass = $display === 'Pending' ? 'grade-pending' : \App\Support\GradeResultPresentation::printClassFor($pfmdKey);
                            @endphp
                            <tr>
                                <td>{{ $q?->title ?? '—' }}</td>
                                <td class="col-result"><span class="grade-badge {{ $badgeClass }}">{{ $display }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @empty
        <p class="empty-note">No subject grades recorded yet.</p>
    @endforelse

    <section class="subject-block">
        <h2 class="subject-name">Scheduled exams</h2>
        @if ($examMarks->isEmpty())
            <p class="empty-note">No exam marks recorded.</p>
        @else
            <table class="grade-table">
                <colgroup>
                    <col class="col-task">
                    <col class="col-result">
                </colgroup>
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th class="col-result">Score</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($examMarks as $mark)
                        @php
                            $examTitle = $mark->examSchedule?->title ?? '—';
                            $examType = $mark->examSchedule?->examType?->name;
                            $examDate = $mark->examSchedule?->exam_on?->displayDate();
                            $score = $mark->score !== null ? number_format((float) $mark->score, 0) : '—';
                            $max = $mark->examSchedule?->max_marks !== null ? number_format((float) $mark->examSchedule->max_marks, 0) : null;
                            $scoreDisplay = $max !== null && $score !== '—' ? "{$score} / {$max}" : $score;
                        @endphp
                        <tr>
                            <td>
                                {{ $examTitle }}
                                @if ($examType || $examDate)
                                    <span style="display:block;font-size:11px;font-weight:600;color:var(--muted);margin-top:2px;">
                                        {{ collect([$examType, $examDate])->filter()->implode(' · ') }}
                                    </span>
                                @endif
                            </td>
                            <td class="col-result">{{ $scoreDisplay }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

</body>
</html>
