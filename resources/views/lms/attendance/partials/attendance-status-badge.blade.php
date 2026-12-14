@props([
    'status',
    'label' => null,
    'variant' => 'pill',
])

@php
    $label = $label ?? match ($status) {
        \App\Models\AttendanceEntry::PRESENT => 'Present',
        \App\Models\AttendanceEntry::ABSENT => 'Absent',
        \App\Models\AttendanceEntry::LEAVE => 'Leave',
        default => '—',
    };
@endphp

@if ($variant === 'compact')
    <span @class([
        'inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold ring-1 ring-inset',
        'bg-emerald-50 text-emerald-800 ring-emerald-200/80' => $status === \App\Models\AttendanceEntry::PRESENT,
        'bg-red-50 text-red-800 ring-red-200/80' => $status === \App\Models\AttendanceEntry::ABSENT,
        'bg-amber-50 text-amber-900 ring-amber-200/80' => $status === \App\Models\AttendanceEntry::LEAVE,
        'bg-surface-muted text-ink-muted ring-border' => ! in_array($status, [\App\Models\AttendanceEntry::PRESENT, \App\Models\AttendanceEntry::ABSENT, \App\Models\AttendanceEntry::LEAVE], true),
    ])>{{ $status ?: '—' }}</span>
@else
    <span @class([
        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
        'bg-emerald-50 text-emerald-800 ring-emerald-200/80' => $status === \App\Models\AttendanceEntry::PRESENT,
        'bg-red-50 text-red-800 ring-red-200/80' => $status === \App\Models\AttendanceEntry::ABSENT,
        'bg-amber-50 text-amber-900 ring-amber-200/80' => $status === \App\Models\AttendanceEntry::LEAVE,
        'bg-surface-muted text-ink-muted ring-border' => ! in_array($status, [\App\Models\AttendanceEntry::PRESENT, \App\Models\AttendanceEntry::ABSENT, \App\Models\AttendanceEntry::LEAVE], true),
    ])>
        <span @class([
            'font-bold',
            'text-emerald-700' => $status === \App\Models\AttendanceEntry::PRESENT,
            'text-red-700' => $status === \App\Models\AttendanceEntry::ABSENT,
            'text-amber-800' => $status === \App\Models\AttendanceEntry::LEAVE,
        ])>{{ $status ?: '—' }}</span>
        <span>{{ $label }}</span>
    </span>
@endif
