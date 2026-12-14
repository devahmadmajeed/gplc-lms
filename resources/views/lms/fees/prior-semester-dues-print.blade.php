@php
    $ledgerLogoUrl = \App\Support\InstituteBranding::receiptLogoAssetUrl();
    $rollDisplay = \App\Support\StudentRoll::display($headerRoll ?? '');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Semester dues ledger — '.$student->full_name) }}</title>
    @include('partials.poppins-font')
    @vite(['resources/css/app.css'])
    @include('lms.fees.partials.prior-semester-dues-print-styles')
</head>
<body>
    <div class="no-print screen-toolbar">
        <button type="button" onclick="window.print()">Print</button>
    </div>
    <div class="ledger-sheet">
        <header class="top">
            <div class="logo-slot">
                @if ($ledgerLogoUrl)
                    <img src="{{ $ledgerLogoUrl }}" alt="">
                @else
                    <div class="fallback">Logo<br>Settings or reciept-logo</div>
                @endif
            </div>
            <div class="meta">
                <h1>Semester dues ledger</h1>
                <p class="subtitle">Previous and current semesters</p>
                <dl>
                    <dd>{{ $student->full_name }}</dd>
                    <dd>{{ $rollDisplay !== '' ? $rollDisplay : '—' }}</dd>
                    <dd>{{ $headerSemester ?? $currentSection ?? '—' }}</dd>
                </dl>
            </div>
        </header>

        <table class="pending-summary">
            <tbody>
                <tr>
                    <th>Prior pending</th>
                    <td>@money($summary['prior_outstanding'] ?? 0)</td>
                    <th>Current pending</th>
                    <td>@money($summary['current_outstanding'] ?? 0)</td>
                    <th>Total pending</th>
                    <td>@money($summary['total_outstanding'])</td>
                </tr>
            </tbody>
        </table>

        @forelse ($ledgerSections as $section)
            <h2 class="section-title">
                {{ $section['label'] }}
                @if ($section['is_current_semester'] ?? false)
                    · Current
                @else
                    · Previous
                @endif
            </h2>
            @if (count($section['rows'] ?? []) > 0)
                @include('lms.students.partials.fee-ledger-table', ['rows' => $section['rows'], 'forPrint' => true, 'showSectionTotals' => true])
            @elseif (! empty($section['full_waiver_note']))
                <p class="empty-note">{{ $section['full_waiver_note'] }}</p>
            @else
                <p class="empty-note">No charges or receipts for this semester.</p>
            @endif
        @empty
            <p class="empty-note">No ledger rows for previous or current semesters.</p>
        @endforelse

        <div class="bottom-grid">
            @if (($packageDetailsRows ?? []) !== [])
                <div class="footer-card">
                    <h3 class="box-title">Package details</h3>
                    @include('lms.students.partials.package-details-table', [
                        'forPrint' => true,
                        'packageDetailsRows' => $packageDetailsRows,
                    ])
                </div>
            @endif
            <div class="footer-card">
                <h3 class="box-title">Summary (previous + current)</h3>
                <table class="sum-table">
                    <tbody>
                        <tr>
                            <th>Total receivable</th>
                            <td>@money($ledgerTotals['charged'])</td>
                        </tr>
                        <tr>
                            <th>Paid on charges</th>
                            <td>@money($ledgerTotals['allocated_on_charges'])</td>
                        </tr>
                        <tr>
                            <th>Outstanding</th>
                            <td>@money($ledgerTotals['outstanding'])</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
