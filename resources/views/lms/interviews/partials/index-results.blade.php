@php
    $totals = $interviewTotals ?? \App\Support\InstituteBranding::interviewSheetTotals();
@endphp

@if ($search !== '')
    <x-lms.data-shell title="Student interview records" class="mt-6">
        @if ($studentResults === null || $studentResults->isEmpty())
            <p class="py-8 text-center text-sm text-ink-muted">No interview records found for <strong class="text-ink">{{ $search }}</strong>.</p>
        @else
            <p class="mb-4 text-sm text-ink-muted">
                {{ $studentResults->total() }} record{{ $studentResults->total() === 1 ? '' : 's' }} for <strong class="text-ink">{{ $search }}</strong> across all interview dates
            </p>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="pb-3 pr-3">Interview date</th>
                            <th class="pb-3 pr-3">Student</th>
                            <th class="pb-3 pr-3">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('Inter', $totals['inter']) }}</th>
                            <th class="pb-3 pr-3">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('English-I', $totals['english_i']) }}</th>
                            <th class="pb-3 pr-3">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('English-II', $totals['english_ii']) }}</th>
                            <th class="pb-3 pr-3">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('LAT', $totals['lat']) }}</th>
                            <th class="pb-3 pr-3">Father occupation</th>
                            <th class="pb-3 pr-3">Comment</th>
                            <th class="pb-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-ink">
                        @foreach ($studentResults as $entry)
                            <tr class="border-b border-border/80 last:border-0">
                                <td class="py-3 pr-3 font-medium whitespace-nowrap">{{ \App\Support\LmsDate::format($entry->session?->interviewed_on) }}</td>
                                <td class="py-3 pr-3 font-medium">{{ $entry->enquiry?->child_name ?? '—' }}</td>
                                <td class="py-3 pr-3 text-ink-muted">{{ $entry->inter_marks ?? '—' }}</td>
                                <td class="py-3 pr-3 text-ink-muted">{{ $entry->english_i_marks ?? '—' }}</td>
                                <td class="py-3 pr-3 text-ink-muted">{{ $entry->english_ii_marks ?? '—' }}</td>
                                <td class="py-3 pr-3 text-ink-muted">{{ $entry->lat_marks ?? '—' }}</td>
                                <td class="py-3 pr-3 text-ink-muted">{{ $entry->fatherOccupationDisplay() ?: '—' }}</td>
                                <td class="py-3 pr-3">
                                    @if (filled($entry->comment_status))
                                        <span class="inline-flex rounded-full bg-surface-muted px-2 py-0.5 text-xs font-medium">
                                            {{ $entry->commentDisplay() }}
                                        </span>
                                    @else
                                        <span class="text-ink-muted">—</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    @include('lms.interviews.partials.record-actions', [
                                        'enquiry' => $entry->enquiry,
                                        'returnTo' => 'interviews',
                                        'compact' => true,
                                        'sessionUrl' => $entry->session ? route('interviews.show', $entry->session) : null,
                                        'printUrl' => $entry->session ? route('interviews.print', $entry->session) : null,
                                        'interviewSessionId' => $entry->session?->id,
                                    ])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($studentResults->hasPages())
                <div class="mt-4 border-t border-border pt-4">
                    {{ $studentResults->links() }}
                </div>
            @endif
        @endif
    </x-lms.data-shell>
@endif

@php
    if (filled($date)) {
        $sessionsTitle = 'Interview sessions on '.\App\Support\LmsDate::format($date);
    } else {
        $sessionsTitle = 'Saved interview sessions';
    }
@endphp

<x-lms.data-shell :title="$sessionsTitle" class="mt-6">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead>
                <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <th class="pb-3 pr-4">Interview date</th>
                    <th class="pb-3 pr-4">Applicants</th>
                    <th class="pb-3 pr-4">Comments summary</th>
                    <th class="pb-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="text-ink">
                @forelse ($sessions as $session)
                    @php
                        $commentCounts = $session->entries
                            ->filter(fn ($entry) => filled($entry->comment_status))
                            ->countBy('comment_status');
                    @endphp
                    <tr class="border-b border-border/80 last:border-0">
                        <td class="py-3 pr-4 font-medium">{{ \App\Support\LmsDate::format($session->interviewed_on) }}</td>
                        <td class="py-3 pr-4 text-ink-muted">{{ $session->entries_count }}</td>
                        <td class="py-3 pr-4 text-ink-muted">
                            @if ($commentCounts->isEmpty())
                                —
                            @else
                                @foreach ($commentCounts as $status => $count)
                                    <span class="mr-2 inline-flex items-center rounded-full bg-surface-muted px-2 py-0.5 text-xs font-medium">
                                        {{ $commentStatusLabels[$status] ?? $status }} ({{ $count }})
                                    </span>
                                @endforeach
                            @endif
                        </td>
                        <td class="py-3 text-right">
                            <a href="{{ route('interviews.show', $session) }}" class="font-semibold text-accent hover:text-accent-hover">Open</a>
                            <span class="mx-1 text-ink-muted">·</span>
                            <a href="{{ route('interviews.print', $session) }}" target="_blank" class="font-semibold text-ink-muted hover:text-ink">Print</a>
                            <span class="mx-1 text-ink-muted">·</span>
                            @include('lms.interviews.partials.delete-sheet-trigger', ['session' => $session])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center text-sm text-ink-muted">
                            @if (filled($date))
                                No interview sessions on <strong class="text-ink">{{ \App\Support\LmsDate::format($date) }}</strong>.
                            @else
                                No interview sessions yet. Select applicants above to start one.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sessions->hasPages())
        <div class="mt-4 border-t border-border pt-4">
            {{ $sessions->links() }}
        </div>
    @endif
</x-lms.data-shell>
