@php
    $student = (object) [
        'full_name' => $enquiryChallan->displayApplicantName(),
        'father_name' => $enquiryChallan->displayFatherName(),
    ];
    $rollDisplay = \App\Models\EnquiryChallan::INTERVIEW_PRINT_ROLL;
    $classDisplay = \App\Models\EnquiryChallan::INTERVIEW_PRINT_CLASS;
    $challanDisplay = $enquiryChallan->challan_no;
    $dueOn = $enquiryChallan->due_on;
    $totalAmount = (float) $enquiryChallan->total_amount;
    $lineRows = $enquiryChallan->items
        ->map(fn ($item) => ['label' => $item->label, 'amount' => (int) round((float) $item->amount)])
        ->values()
        ->all();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Challan '.$challanDisplay) }}</title>
    @include('lms.fees.partials.challan-print-styles')
</head>
<body>
<div class="challan-print-root">
@include('lms.fees.partials.challan-sheet-grid', [
    'student' => $student,
    'enrollment' => null,
    'batch' => null,
    'rollDisplay' => $rollDisplay,
    'classDisplay' => $classDisplay,
    'challanDisplay' => $challanDisplay,
    'dueOn' => $dueOn,
    'isEphemeral' => false,
    'lineRows' => $lineRows,
    'totalAmount' => $totalAmount,
    'challan' => null,
    'batchChallanLayout' => true,
    'fixedHeaderRows' => true,
])
</div>
</body>
</html>
