@php
    $student = $print['student'];
    $enrollment = $print['enrollment'];
    $batch = $print['batch'];
    $dueOn = $print['due_on'] ?? null;
    $totalAmount = $print['total_amount'];
    $lineRows = $print['lines'];
    $rollDisplay = \App\Support\StudentRoll::displayOrNull($enrollment?->roll_no)
        ?? ($student?->admission_no ?? '—');
    $challanDisplay = $rollDisplay;
    $classDisplay = $batch?->displayLabel() ?? '—';
    $challanInstituteName = trim(preg_replace('/\s+/', ' ', preg_replace('/\bLMS\b/iu', '', (string) config('app.name')) ?? ''));
    $challanSubtitle = '(Affiliated with University of the Punjab)';
    $logo = $challanLogoDataUrl ?? \App\Support\InstituteBranding::challanSheetLogoUrl();
    $stamp = $challanStampDataUrl ?? \App\Support\InstituteBranding::challanSheetStampUrl();
    $border = '0.5px solid #111';
    $outer = '1px solid #111';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ \App\Support\PageTitle::format('Challan '.$challanDisplay) }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            color: #111;
            background: #fff;
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
        }
        .grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .grid > tbody > tr > td { width: 33.33%; vertical-align: top; padding: 0 2px; }
        .sheet { width: 100%; border-collapse: collapse; border: {{ $outer }}; font-size: 10px; }
        .sheet th, .sheet td {
            border: {{ $border }};
            padding: 2px 3px;
            vertical-align: middle;
        }
        .black { background: #000; color: #fff; }
        .c { text-align: center; }
        .l { text-align: left; }
        .b { font-weight: 700; }
        .badge {
            float: right;
            padding: 1px 8px;
            border: 1px solid #111;
            background: #e5e5e5;
            font-size: 9px;
            font-weight: 700;
        }
        .note {
            font-size: 8.5px;
            text-align: left;
            padding: 3px 4px;
            border: 2px solid #000;
        }
        img.logo { width: 54px; height: 54px; }
        img.stamp { width: 64px; height: 64px; }
        .stamp-cell { height: 70px; text-align: center; border: none; }
        .stamp-gap { border: none; background: #fff; }
        .stamp-lbl {
            background: #000;
            color: #fff;
            font-size: 9px;
            text-align: center;
            font-weight: 700;
            padding: 2px 3px;
            border-top: {{ $border }};
            border-bottom: {{ $border }};
            border-left: none;
            border-right: none;
        }
        .title { font-weight: 700; font-size: 12px; padding: 4px 2px 1px; }
        .sub { font-size: 9px; padding-bottom: 2px; }
        .bank { font-size: 13px; }
        .pay { font-size: 9.5px; }
        .section { font-size: 11px; }
        .total { font-size: 12px; border-top: 3px solid #000; }
        .footer { font-size: 8.5px; }
    </style>
</head>
<body>
<table class="grid" cellpadding="0" cellspacing="0">
    <tr>
        @foreach (['Bank Copy', 'College Copy', 'Student Copy'] as $copy)
            <td>
                <table class="sheet">
                    <tr>
                        <th style="width:58px;" class="c">
                            <img class="logo" src="{{ $logo }}" alt="">
                        </th>
                        <th colspan="3" style="padding:0;">
                            <span class="badge">{{ $copy }}</span>
                            <div class="c">
                                <div class="title">{{ $challanInstituteName }}</div>
                                @if ($challanSubtitle !== '')
                                    <div class="sub">{{ $challanSubtitle }}</div>
                                @endif
                            </div>
                        </th>
                    </tr>
                    <tr><th colspan="4" class="black c bank">Bank AL-Habib Limited</th></tr>
                    <tr><th colspan="4" class="c bank">Collection A/c 0080-900279-01</th></tr>
                    <tr><th colspan="4" class="black c pay">Payable at any Branch of Bank AL-Habib Limited in Gujranwala</th></tr>

                    <tr>
                        <td class="b">Issue Date</td>
                        <td>{{ now()->displayDate() }}</td>
                        <td class="b">Name</td>
                        <td>{{ $student?->full_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="b">Roll No.</td>
                        <td>{{ $rollDisplay }}</td>
                        <td class="b">Father Name</td>
                        <td>{{ $student?->father_name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="b">Challan No.</td>
                        <td>{{ $challanDisplay }}</td>
                        <td class="b">Class</td>
                        <td>{{ $classDisplay }}</td>
                    </tr>
                    <tr>
                        <td class="b">Due Date</td>
                        <td colspan="3" class="c b">{{ $dueOn ? $dueOn->displayDate() : '—' }}</td>
                    </tr>

                    <tr>
                        <th colspan="2" class="black c section">Particulars</th>
                        <th colspan="2" class="black c section">Rupees.</th>
                    </tr>
                    @foreach ($lineRows as $row)
                        <tr>
                            <td colspan="2">{{ $row['label'] }}</td>
                            <td colspan="2" class="c">@money(\App\Support\MoneyAmount::wholeRupees($row['amount'] ?? 0))</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2" class="b total">TOTAL</td>
                        <td colspan="2" class="c b total">@money(\App\Support\MoneyAmount::wholeRupees($totalAmount ?? 0))</td>
                    </tr>

                    <tr><th colspan="4" class="black l">Notes</th></tr>
                    <tr><th colspan="4" class="note">&#9632; Rs 500/- (Late Fee Fine) will be charged after last date of payment</th></tr>
                    <tr><th colspan="4" class="note">&#9632; Rs 50/- will be charged in case of reissuance of Challan</th></tr>
                    <tr><th colspan="4" class="note">&#9632; Scholarship will be continued on basis of 80% attendance</th></tr>
                    <tr><th colspan="4" class="note">&#9632; Fee concession will be continued on basis of 80% attendance</th></tr>
                    <tr><th colspan="4" class="note">&#9632; Dues once paid are non-refundable/non-transferable</th></tr>
                    <tr><th colspan="4" class="note">The admission is provisional; confirmation is conditional with approval of University of the Punjab.</th></tr>

                    <tr>
                        <td colspan="4" style="padding:0; border-left:{{ $outer }}; border-right:{{ $outer }}; border-top:none; border-bottom:none;">
                            <table style="width:100%; border-collapse:collapse; table-layout:fixed;">
                                <colgroup>
                                    <col style="width:42%;">
                                    <col style="width:16%;">
                                    <col style="width:42%;">
                                </colgroup>
                                <tr>
                                    <td class="stamp-cell"><img class="stamp" src="{{ $stamp }}" alt=""></td>
                                    <td class="stamp-gap"></td>
                                    <td class="stamp-gap"></td>
                                </tr>
                                <tr>
                                    <th class="stamp-lbl">College Stamp</th>
                                    <td class="stamp-gap"></td>
                                    <th class="stamp-lbl">Bank Stamp</th>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <th colspan="4" class="c footer">These semester fund amounts are intended for college account and should be deposited only through the specified bank channel.</th>
                    </tr>
                </table>
            </td>
        @endforeach
    </tr>
</table>
</body>
</html>
