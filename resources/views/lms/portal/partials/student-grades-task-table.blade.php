@php
    /** @var \Illuminate\Support\Collection $rows */
    /** @var string $taskLabel e.g. Task or Quiz */
    use App\Support\GradeResultPresentation;
@endphp
@if ($rows->isEmpty())
    <p class="text-sm text-ink-muted">No items recorded yet.</p>
@else
    <div class="lms-bordered-table-wrap overflow-hidden rounded-xl border border-border">
        <table class="lms-bordered-table !min-w-0 w-full table-fixed">
            <colgroup>
                <col class="w-1/2">
                <col class="w-1/2">
            </colgroup>
            <thead>
                <tr>
                    <th>{{ $taskLabel }}</th>
                    <th class="text-right">Result</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $gradable = $row->gradable;
                        $submission = $row->submission;
                        $grade = $gradable ? $gradable->formatSubmissionGrade($submission) : null;
                        $gradeLabel = $gradable instanceof \App\Models\Assignment
                            ? GradeResultPresentation::labelFromAssignment($gradable, $submission)
                            : ($gradable instanceof \App\Models\Quiz
                                ? GradeResultPresentation::labelFromQuiz($gradable, $submission)
                                : null);
                        $display = $grade ?? ($submission?->submitted_at ? 'Pending' : '—');
                        $resultClass = $display === 'Pending'
                            ? 'inline-block rounded-md bg-amber-100 px-2.5 py-1 text-base font-bold text-amber-900'
                            : GradeResultPresentation::tailwindFor($gradeLabel).' !text-base !font-bold';
                    @endphp
                    <tr>
                        <td class="!text-base !font-semibold !text-ink">{{ $gradable?->title ?? '—' }}</td>
                        <td class="!text-right !text-base tabular-nums">
                            <span class="{{ $resultClass }}">{{ $display }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
