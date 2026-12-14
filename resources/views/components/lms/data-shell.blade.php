@props(['title' => null, 'contentOverflow' => false, 'flushTable' => false])
@php
    $shellClass = $flushTable
        ? 'min-w-0 max-w-full overflow-x-auto overflow-y-visible rounded-2xl border border-border bg-surface shadow-card'
        : (($contentOverflow ? 'overflow-visible' : 'overflow-hidden').' rounded-2xl border border-border bg-surface shadow-card');
    $isTeacherPortal = auth()->check() && auth()->user()->role === 'teacher';
    $bodyClass = $flushTable ? 'min-w-0 pb-4 pt-0 sm:pb-5' : 'p-4 sm:p-5';
    if ($isTeacherPortal) {
        $bodyClass .= ' lms-teacher-shell-body';
    }
@endphp
<div {{ $attributes->merge(['class' => $shellClass]) }}>
    @if ($title)
        <div class="border-b border-border bg-surface-muted/50 px-5 py-3.5">
            <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
        </div>
    @endif
    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>
</div>
