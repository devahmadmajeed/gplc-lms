<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ \App\Support\PageTitle::format('Student profile — '.$student->full_name) }}</title>
    <style>
        @page { margin: 14mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        .page-border {
            border: 3px solid #0f172a;
            padding: 12px 14px 16px;
            min-height: 0;
        }
        .header-row {
            display: table;
            width: 100%;
            margin-bottom: 14px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
        }
        .header-row .logo-cell {
            display: table-cell;
            width: 92px;
            vertical-align: middle;
        }
        .header-row .title-cell {
            display: table-cell;
            vertical-align: middle;
            padding-left: 10px;
        }
        .logo-cell img { max-width: 88px; max-height: 72px; object-fit: contain; }
        .institute { font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }
        .doc-title { font-size: 12px; margin-top: 4px; color: #334155; font-weight: 600; }
        .meta { font-size: 9px; color: #64748b; margin-top: 4px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.grid td { border: 1px solid #0f172a; padding: 6px 8px; vertical-align: top; }
        table.grid td.label { width: 38%; font-weight: 700; background: #f1f5f9; }
        table.grid td.val { font-weight: 400; }
    </style>
</head>
<body>
    <div class="page-border">
        <div class="header-row">
            <div class="logo-cell">
                @if (! empty($logoDataUrl))
                    <img src="{{ $logoDataUrl }}" alt="Logo">
                @endif
            </div>
            <div class="title-cell">
                <div class="institute">{{ $instituteName }}</div>
                <div class="doc-title">Student profile record</div>
                <div class="meta">Printed {{ now()->displayDateTime24() }}</div>
            </div>
        </div>

        <table class="grid">
            @foreach ($rows as $row)
                <tr>
                    <td class="label">{{ $row['label'] }}</td>
                    <td class="val">{{ $row['value'] !== '' ? $row['value'] : '—' }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</body>
</html>
