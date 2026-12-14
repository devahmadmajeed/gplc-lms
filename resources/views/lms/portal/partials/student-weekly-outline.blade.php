@props(['outline' => null])
@if (!$outline || $outline->topics->isEmpty())
    <p class="text-sm text-ink-muted">No syllabus breakdown published yet for this subject.</p>
@else
    @php
        $topicsByWeek = $outline->topics->groupBy(fn ($topic) => (int) ($topic->week_number ?: 1));
    @endphp
    <div class="space-y-3">
        @for ($week = 1; $week <= 16; $week++)
            @php $weekTopics = $topicsByWeek->get($week, collect()); @endphp
            <details class="overflow-hidden rounded-xl border border-border/80" @if ($week === 1) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between bg-surface-muted/60 px-4 py-2.5 text-sm font-semibold text-ink">
                    <span>Week {{ $week }}</span>
                    <span class="text-xs text-ink-muted">{{ $weekTopics->count() }} topics</span>
                </summary>
                <div class="space-y-2 p-3">
                    @forelse ($weekTopics as $topic)
                        @php
                            $state = $topic->completionUiState();
                            $rowClasses = match ($state) {
                                'completed' => 'border-emerald-300 bg-emerald-50/90',
                                'incomplete' => 'border-amber-300 bg-amber-50/90',
                                default => 'border-border/70 bg-surface',
                            };
                        @endphp
                        <div class="rounded-lg border px-3 py-2.5 {{ $rowClasses }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-ink">{{ $topic->title }}</p>
                                @if ($topic->isCompleted())
                                    <span class="shrink-0 rounded-full bg-emerald-600 px-2 py-0.5 text-xs font-semibold text-white">Completed</span>
                                @elseif ($topic->isIncomplete())
                                    <span class="shrink-0 rounded-full bg-amber-500 px-2 py-0.5 text-xs font-semibold text-white">Incomplete</span>
                                @endif
                            </div>
                            @if ($topic->isIncomplete() && filled($topic->incomplete_reason))
                                <p class="mt-1.5 text-xs text-amber-900">
                                    <span class="font-semibold">Reason:</span> {{ $topic->incomplete_reason }}
                                </p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">No topics in this week yet.</p>
                    @endforelse
                </div>
            </details>
        @endfor
    </div>
@endif
