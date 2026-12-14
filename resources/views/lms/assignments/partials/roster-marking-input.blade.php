@php
    /** @var \App\Models\Assignment|\App\Models\Quiz $gradable */
    $gradable = $gradable ?? $assignment;
    /** @var \App\Models\Student $student */
    /** @var \App\Models\AssignmentSubmission|\App\Models\QuizSubmission|null $sub */
@endphp
@if ($gradable->usesPfmdGrading())
    <select
        name="grade_label[{{ $student->id }}]"
        class="lms-select w-full rounded-lg border border-border px-2 py-1.5 text-sm"
        @disabled(! $sub)
    >
        <option value="">—</option>
        @foreach (config('lms.assignment_pfmd_grades', []) as $value => $label)
            <option value="{{ $value }}" @selected(old('grade_label.'.$student->id, $sub?->grade_label) === $value)>{{ $label }}</option>
        @endforeach
    </select>
@elseif ($gradable->usesPercentageGrading())
    <div class="flex items-center gap-1">
        <input
            type="number"
            step="1"
            min="0"
            max="100"
            name="marks[{{ $student->id }}]"
            value="{{ old('marks.'.$student->id, $sub?->marks) }}"
            class="w-20 rounded-lg border border-border px-2 py-1.5 text-sm"
            @disabled(! $sub)
        >
        <span class="text-xs text-ink-muted">%</span>
    </div>
@else
    <div class="flex items-center gap-1">
        <input
            type="number"
            step="0.01"
            min="0"
            inputmode="decimal"
            data-lms-decimal-mark="1"
            @if ($gradable->max_marks) max="{{ $gradable->max_marks }}" @endif
            name="marks[{{ $student->id }}]"
            value="{{ old('marks.'.$student->id, $sub?->marks) }}"
            class="lms-mark-input w-24 rounded-lg border border-border px-2 py-1.5 text-sm"
            @disabled(! $sub)
        >
        @if ($gradable->max_marks)
            <span class="text-xs text-ink-muted">/ {{ \App\Support\MarkDisplay::format($gradable->max_marks) }}</span>
        @endif
    </div>
@endif
