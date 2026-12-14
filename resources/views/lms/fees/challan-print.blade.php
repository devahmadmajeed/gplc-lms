@php
    $p = $print ?? null;
    if ($p) {
        $student = $p['student'];
        $enrollment = $p['enrollment'];
        $batch = $p['batch'];
        $challanNo = $p['challan_no'];
        $dueOn = $p['due_on'] ?? null;
        $totalAmount = $p['total_amount'];
        $lineRows = $p['lines'];
        $isEphemeral = true;
    } else {
        $challan->loadMissing(['student', 'enrollment.batch.academicLevel', 'enrollment.batch.academicYear', 'items']);
        $student = $challan->student;
        $enrollment = $challan->enrollment;
        $batch = $enrollment?->batch;
        $challanNo = $challan->challan_no;
        $dueOn = $challan->due_on;
        $totalAmount = $challan->total_amount;
        $lineRows = [];
        $isEphemeral = false;
    }
    $rollDisplay = \App\Support\StudentRoll::displayOrNull($enrollment?->roll_no)
        ?? ($student?->admission_no ?? '—');
    $challanDisplay = $isEphemeral ? $rollDisplay : $challanNo;
    $showToolbar = (bool) ($showToolbar ?? false);
    $forBrowserPdf = (bool) ($forBrowserPdf ?? false);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Challan '.$challanDisplay) }}</title>
    @include('lms.fees.partials.challan-print-styles', ['forBrowserPdf' => $forBrowserPdf])
</head>
<body>
@if ($showToolbar)
    <div class="no-print challan-toolbar">
        <button type="button" onclick="window.print()">Print challan</button>
    </div>
@endif
<div class="challan-print-root">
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
    'challan' => $isEphemeral ? null : $challan,
    'batchChallanLayout' => true,
    'fixedHeaderRows' => $isEphemeral || ($lineRows !== []),
    'challanLogoUrl' => $challanLogoDataUrl ?? null,
    'challanStampUrl' => $challanStampDataUrl ?? null,
    'forBrowserPdf' => $forBrowserPdf,
])
</div>
</body>
</html>
