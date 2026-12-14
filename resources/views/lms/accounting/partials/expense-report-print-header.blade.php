@php
    $subtitle = $subtitle ?? null;
@endphp
<header class="report-header">
    <div class="report-header__logos">
        <div class="report-header__logo">
            @if ($logoLeftDataUrl ?? null)
                <img src="{{ $logoLeftDataUrl }}" alt="">
            @endif
        </div>
        <div class="report-header__center">
            @if (($instituteDisplayName ?? '') !== '')
                <h1 class="report-header__institute">{{ $instituteDisplayName }}</h1>
            @endif
            <p class="report-header__title">Monthly Expense Report</p>
            <div class="report-header__meta">
                <span class="report-badge">{{ $month_label }}</span>
                @if ($subtitle)
                    <span class="report-badge report-badge--muted">{{ $subtitle }}</span>
                @endif
            </div>
        </div>
        <div class="report-header__logo report-header__logo--right">
            @if ($logoRightDataUrl ?? null)
                <img src="{{ $logoRightDataUrl }}" alt="">
            @endif
        </div>
    </div>
    <div class="report-header__rule" aria-hidden="true"></div>
</header>
