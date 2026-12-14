<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ \App\Support\PageTitle::format('Batch challans') }}</title>
    @include('lms.fees.partials.challan-print-styles')
</head>
<body>
@foreach ($sheets as $sheet)
    @php
        $student = $sheet['student'];
        $enrollment = $sheet['enrollment'];
        $batch = $sheet['batch'];
        $rollDisplay = \App\Support\StudentRoll::displayOrNull($enrollment?->roll_no)
            ?? ($student?->admission_no ?? '—');
        $challanDisplay = $rollDisplay;
        $isEphemeral = true;
        $lineRows = $sheet['lines'];
        $totalAmount = (float) $sheet['total'];
    @endphp
    <div class="challan-page challan-print-root">
        @include('lms.fees.partials.challan-sheet-grid', [
            'student' => $student,
            'enrollment' => $enrollment,
            'batch' => $batch,
            'rollDisplay' => $rollDisplay,
            'challanDisplay' => $challanDisplay,
            'dueOn' => $dueOn,
            'isEphemeral' => $isEphemeral,
            'lineRows' => $lineRows,
            'totalAmount' => $totalAmount,
            'challan' => null,
            'batchChallanLayout' => true,
            'fixedHeaderRows' => true,
        ])
    </div>
@endforeach
</body>
</html>
