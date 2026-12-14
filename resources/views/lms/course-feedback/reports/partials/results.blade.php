<x-lms.data-shell :title="$title">
    <p class="mb-6 text-sm text-ink-muted">
        Course responses: <span class="font-semibold text-ink">{{ $report['submission_count'] }}</span>
    </p>

    @forelse ($report['subjects'] as $subjectReport)
        <div class="mb-8 space-y-4 border-b border-border/70 pb-8 last:mb-0 last:border-0 last:pb-0">
            <h3 class="text-sm font-semibold text-ink">{{ $subjectReport->subject_name }}</h3>
            @include('lms.course-feedback.reports.partials.summary-table', [
                'title' => 'Summary — '.$subjectReport->subject_name,
                'summary' => $subjectReport->summary,
                'total' => $subjectReport->summary_total,
                'scale' => $scale,
                'colors' => $chartColors,
            ])
        </div>
    @empty
        <p class="text-sm text-ink-muted">No responses yet.</p>
    @endforelse
</x-lms.data-shell>
