{{-- Three bank copies: expects $student, $enrollment, $batch, $rollDisplay, $challanDisplay, $dueOn, $isEphemeral, $lineRows, $totalAmount, and for legacy $challan --}}
@php
    $challanLogoUrl = $challanLogoUrl
        ?? \App\Support\InstituteBranding::challanSheetLogoUrl();
    $challanStampUrl = $challanStampUrl
        ?? \App\Support\InstituteBranding::challanSheetStampUrl();
    $challanInstituteName = trim(preg_replace('/\s+/', ' ', preg_replace('/\bLMS\b/iu', '', (string) config('app.name')) ?? ''));
    $batchChallanLayout = (bool) ($batchChallanLayout ?? false);
    $fixedHeaderRows = (bool) ($fixedHeaderRows ?? false);
    $challanSubtitle = '(Affiliated with University of the Punjab)';
    $cellBorder = '0.5px solid #111';
    $outerBorder = $batchChallanLayout ? '1px solid #111' : $cellBorder;
    $stampWrapStyle = $batchChallanLayout
        ? "padding: 0; border-left: {$outerBorder}; border-right: {$outerBorder}; border-top: none; border-bottom: none;"
        : "padding: 0; border: {$cellBorder};";
    $noteMark = '✓';
@endphp
<table class="challan-grid-table" cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed;">
    <tr>
        @foreach (['Bank Copy', 'College Copy', 'Student Copy'] as $copy)
            <td class="challan-copy" style="width:33.33%; vertical-align:top; padding:0 3px;">
                <table class="challan-table" style="width:100%; border-collapse:collapse; font-size:11px; background:#fff; @if($batchChallanLayout) border: {{ $outerBorder }}; @else border: {{ $cellBorder }}; @endif">
                    <tbody>
                    <tr>
                        <th style="width:68px; text-align:center; @if($batchChallanLayout) border-top: {{ $outerBorder }}; border-left: {{ $outerBorder }}; border-right:none; border-bottom:none; @else border: {{ $cellBorder }}; @endif vertical-align:middle; padding:4px 2px;">
                            <img
                                src="{{ $challanLogoUrl }}"
                                alt="College logo"
                                width="62"
                                height="62"
                                style="width:62px; height:62px; object-fit:cover; border-radius:50%; display:block; margin:0 auto;"
                                @unless($forBrowserPdf ?? false) onerror="this.onerror=null;this.src='{{ asset('images/challan/default-logo.svg') }}'" @endunless
                            >
                        </th>
                        <th colspan="3" style="@if($batchChallanLayout) border-top: {{ $outerBorder }}; border-right: {{ $outerBorder }}; border-left:none; border-bottom:none; @else border: {{ $cellBorder }}; @endif padding:0; vertical-align:top;">
                            <span style="float:right; padding:2px 10px; border-left: {{ $cellBorder }}; border-bottom: {{ $cellBorder }}; background:#e5e5e5; font-size:10px; font-weight:700;">{{ $copy }}</span>
                            <div style="text-align:center; padding:4px 28px 4px 4px;">
                                <div style="font-weight:700; font-size:15px; line-height:1.15; padding:4px 2px 2px;">{{ $challanInstituteName }}</div>
                                <div style="font-size:10px; padding-bottom:4px;">{{ $challanSubtitle }}</div>
                            </div>
                        </th>
                    </tr>
                    <tr><th colspan="4" style="background:#000; color:#fff; text-align:center; font-size:15px; border: {{ $cellBorder }}; padding:3px 2px;">Bank AL-Habib Limited</th></tr>
                    <tr><th colspan="4" style="text-align:center; font-size:15px; border: {{ $cellBorder }}; padding:3px 2px;">Collection A/c 0080-900279-01</th></tr>
                    <tr><th colspan="4" style="background:#000; color:#fff; font-size:10px; text-align:center; border: {{ $cellBorder }}; padding:3px 2px;">Payable at any Branch of Bank AL-Habib Limited in Gujranwala</th></tr>

                    <tr>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Issue Date</td>
                        <td style="border: {{ $cellBorder }}; padding:3px 4px;">{{ now()->displayDate() }}</td>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Name</td>
                        <td style="border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">{{ $student?->full_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Roll No.</td>
                        <td style="border: {{ $cellBorder }}; padding:3px 4px;">{{ $rollDisplay }}</td>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Father Name</td>
                        <td style="border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">{{ $student?->father_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Challan No.</td>
                        <td style="border: {{ $cellBorder }}; padding:3px 4px;">{{ $challanDisplay }}</td>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Class</td>
                        <td style="border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">{{ $classDisplay ?? ($batch?->displayLabel() ?? '—') }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:700; border: {{ $cellBorder }}; padding:3px 4px;">Due Date</td>
                        <td colspan="3" style="text-align:center; font-weight:700; border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">{{ $dueOn ? $dueOn->displayDate() : '—' }}</td>
                    </tr>

                    <tr>
                        <th colspan="2" style="background:#000; color:#fff; text-align:center; font-size:13px; border: {{ $cellBorder }}; padding:3px 2px;">Particulars</th>
                        <th colspan="2" style="background:#000; color:#fff; text-align:center; font-size:13px; border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 2px;">Rupees.</th>
                    </tr>
                    @if ($fixedHeaderRows || $isEphemeral)
                        @foreach ($lineRows as $row)
                            <tr>
                                <td colspan="2" style="border: {{ $cellBorder }}; padding:3px 4px;">{{ $row['label'] }}</td>
                                <td colspan="2" style="text-align:center; border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">@money(\App\Support\MoneyAmount::wholeRupees($row['amount'] ?? 0))</td>
                            </tr>
                        @endforeach
                    @else
                        @foreach ($challan->items as $item)
                            <tr>
                                <td colspan="2" style="border: {{ $cellBorder }}; padding:3px 4px;">{{ $item->label }}</td>
                                <td colspan="2" style="text-align:center; border: {{ $cellBorder }}; padding:3px 4px;">@money(\App\Support\MoneyAmount::wholeRupees($item->amount))</td>
                            </tr>
                        @endforeach
                    @endif
                    <tr>
                        <td colspan="2" style="border-top:3px solid #000; font-weight:700; font-size:14px; border: {{ $cellBorder }}; padding:3px 4px;">TOTAL</td>
                        <td colspan="2" style="border-top:3px solid #000; text-align:center; font-weight:700; font-size:14px; border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px;">@money(\App\Support\MoneyAmount::wholeRupees($totalAmount ?? 0))</td>
                    </tr>

                    <tr><th colspan="4" style="background:#000; color:#fff; border: {{ $cellBorder }}; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif padding:3px 4px; text-align:left;">Notes</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif">{{ $noteMark }} Rs 500/- (Late Fee Fine) will be charged after last date of payment</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif">{{ $noteMark }} Rs 50/- will be charged in case of reissuance of Challan</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif">{{ $noteMark }} Scholarship will be continued on basis of 80% attendance</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif">{{ $noteMark }} Fee concession will be continued on basis of 80% attendance</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; @endif">{{ $noteMark }} Dues once paid are non-refundable/non-transferable</th></tr>
                    <tr><th colspan="4" style="border:2px solid #000; font-size:10px; text-align:left; padding:4px 5px; @if($batchChallanLayout) border-right: {{ $outerBorder }}; border-bottom:none; @endif">The admission is provisional; confirmation is conditional with approval of University of the Punjab.</th></tr>

                    <tr>
                        <td colspan="4" style="{{ $stampWrapStyle }}">
                            <table style="width:100%; border-collapse:collapse; table-layout:fixed;">
                                <colgroup>
                                    <col style="width:42%;">
                                    <col style="width:16%;">
                                    <col style="width:42%;">
                                </colgroup>
                                <tbody>
                                <tr>
                                    <td style="height:85px; text-align:center; vertical-align:middle; border:none;">
                                        <img
                                            src="{{ $challanStampUrl }}"
                                            alt="College stamp"
                                            width="80"
                                            height="80"
                                            style="width:80px; height:80px; object-fit:contain;"
                                            @unless($forBrowserPdf ?? false) onerror="this.onerror=null;this.src='{{ asset('images/challan/default-stamp.svg') }}'" @endunless
                                        >
                                    </td>
                                    <td style="border:none; background:#fff;"></td>
                                    <td style="border:none;"></td>
                                </tr>
                                <tr>
                                    <th style="background:#000; color:#fff; font-size:10px; text-align:center; font-weight:700; padding:3px 4px; border-top: {{ $cellBorder }}; border-bottom: {{ $cellBorder }}; border-left:none; border-right:none;">College Stamp</th>
                                    <td style="border:none; background:#fff;"></td>
                                    <th style="background:#000; color:#fff; font-size:10px; text-align:center; font-weight:700; padding:3px 4px; border-top: {{ $cellBorder }}; border-bottom: {{ $cellBorder }}; border-left:none; border-right:none;">Bank Stamp</th>
                                </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <th colspan="4" style="font-size:9px; text-align:center; padding:3px 4px; @if($batchChallanLayout) border: {{ $cellBorder }}; border-left: {{ $outerBorder }}; border-right: {{ $outerBorder }}; border-bottom: {{ $outerBorder }}; @else border: {{ $cellBorder }}; @endif">These semester fund amounts are intended for college account and should be deposited only through the specified bank channel.</th>
                    </tr>
                    </tbody>
                </table>
            </td>
        @endforeach
    </tr>
</table>
