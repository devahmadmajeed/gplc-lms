@extends('layouts.app')
@section('title', 'Quizzes — '.config('app.name'))
@section('heading', 'Quizzes')
@section('container_class', 'max-w-[95rem] min-w-0')
@section('content')
    <div class="lms-quizzes-index-page min-w-0 max-w-full">
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', ['title' => 'All quizzes', 'primaryHref' => staff_route('quizzes.create'), 'primaryLabel' => 'New quiz'])
    <x-lms.data-shell title="List" class="lms-quizzes-index-shell min-w-0" :flushTable="true">
        <div class="lms-table-scroll">
            <table class="lms-quizzes-index-table w-full max-w-full text-left text-sm">
                <colgroup>
                    <col class="lms-quizzes-col-title">
                    <col class="lms-quizzes-col-batch">
                    <col class="lms-quizzes-col-scheduled">
                    <col class="lms-quizzes-col-actions">
                </colgroup>
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 pr-2 lms-col-assignment-title">Title</th>
                        <th class="px-4 py-3 pr-4">Batch</th>
                        <th class="px-4 py-3 pr-4 lms-col-list-scheduled text-center">Scheduled</th>
                        <th class="px-4 py-3 lms-col-actions-stacked text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($quizzes as $q)
                        <tr>
                            <td class="px-4 py-3 pr-2 font-medium lms-col-assignment-title">
                                <span class="lms-quiz-title-cell" title="{{ $q->title }}">{{ $q->title }}</span>
                            </td>
                            <td class="px-4 py-3 pr-4 text-ink-muted">
                                <span class="lms-quiz-batch-cell" title="{{ $q->batch?->displayLabel() ?? '' }}">{{ $q->batch?->displayLabel() ?? '—' }}</span>
                            </td>
                            <td class="lms-col-list-scheduled whitespace-nowrap px-4 py-3 pr-4 tabular-nums">
                                {{ $q->scheduled_at?->displayDateTime() ?? '—' }}
                            </td>
                            <td class="px-4 py-3 lms-col-actions-stacked">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <x-lms.icon-action-stacked compact icon="check-circle" label="Check" variant="success" :href="staff_route('quizzes.roster', $q)" />
                                    <x-lms.icon-action-stacked compact icon="cog" label="Edit" variant="warning" :href="staff_route('quizzes.edit', $q)" />
                                    @if ($q->pdf_path)
                                        <x-lms.icon-action-stacked compact icon="document-text" label="File" variant="info" :href="\App\Support\StoredPublicPath::url($q->pdf_path)" target="_blank" rel="noopener" />
                                    @else
                                        <x-lms.icon-action-stacked compact icon="document-text" label="File" variant="info" disabled />
                                    @endif
                                    <form method="post" action="{{ staff_route('quizzes.destroy', $q) }}" class="inline shrink-0" onsubmit="return confirm('Delete this quiz?');">
                                        @csrf @method('DELETE')
                                        <x-lms.icon-action-stacked compact type="submit" icon="trash" label="Delete" variant="danger" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-ink-muted">No quizzes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 px-4 sm:px-5">{{ $quizzes->links() }}</div>
    </x-lms.data-shell>
    </div>
@endsection
