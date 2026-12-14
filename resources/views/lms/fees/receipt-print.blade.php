<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Fee Receipt '.$payment->receipt_no) }}</title>
    @include('partials.poppins-font')
    @include('lms.fees.partials.receipt-print-styles')
</head>
<body class="receipt-print-standalone">
    <div class="no-print">
        <button type="button" onclick="window.print()">Print receipt</button>
    </div>

    @include('lms.fees.partials.receipt-print-sheet')
    @include('lms.fees.partials.receipt-print-preview-script')
</body>
</html>
