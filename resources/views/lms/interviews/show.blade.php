@extends('layouts.app')

@section('title', 'Interview session — '.config('app.name'))
@section('heading', 'Interview session')
@section('content')
    @php
        $totals = $interviewTotals ?? \App\Support\InstituteBranding::interviewSheetTotals();
        $otherStatus = \App\Models\InterviewSessionEntry::COMMENT_OTHER;
        $cellClass = 'border border-border px-2 py-2 align-middle';
        $fieldClass = 'h-9 w-full rounded-lg border border-border bg-surface px-2 text-sm outline-none focus:border-accent focus:ring-1 focus:ring-accent/20';
    @endphp

    <div class="mb-6 flex flex-wrap items-center gap-3 text-sm">
        <a href="{{ route('interviews.index') }}" class="font-semibold text-accent hover:text-accent-hover">← All interviews</a>
        <span class="text-ink-muted">·</span>
        <a href="{{ route('enquiries.index') }}" class="font-semibold text-ink-muted hover:text-ink">Enquiries</a>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('interviews.update', $session) }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <x-lms.data-shell title="Interview details">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview date</span>
                    <input
                        type="date"
                        name="interviewed_on"
                        value="{{ old('interviewed_on', $session->interviewed_on?->toDateString()) }}"
                        required
                        class="w-full min-w-[12rem] rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover">
                        Save session
                    </button>
                    <a
                        href="{{ route('interviews.print', $session) }}"
                        target="_blank"
                        class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:border-accent hover:text-accent"
                    >
                        Print sheet
                    </a>
                </div>
            </div>
            <p class="mt-3 text-sm text-ink-muted">
                {{ $session->entries->count() }} applicant{{ $session->entries->count() === 1 ? '' : 's' }} in this session. Save comments here anytime, then print when ready.
            </p>
        </x-lms.data-shell>

        <x-lms.data-shell title="Applicants & comments">
            <table class="w-full table-fixed border-collapse text-sm">
                <thead>
                    <tr class="bg-surface-muted text-sm font-semibold text-ink">
                        <th class="{{ $cellClass }} w-[7%] text-center">Sr. No.</th>
                        <th class="{{ $cellClass }} w-[22%]">Student name</th>
                        <th class="{{ $cellClass }} w-[7%] text-center">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('Inter', $totals['inter']) }}</th>
                        <th class="{{ $cellClass }} w-[7%] text-center">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('English-II', $totals['english_ii']) }}</th>
                        <th class="{{ $cellClass }} w-[7%] text-center">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('English-I', $totals['english_i']) }}</th>
                        <th class="{{ $cellClass }} w-[7%] text-center">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel('LAT', $totals['lat']) }}</th>
                        <th class="{{ $cellClass }} w-[15%]">Father occupation</th>
                        <th class="{{ $cellClass }} w-[20%]">Comment</th>
                        <th class="{{ $cellClass }} w-[8%] text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-ink">
                    @foreach ($session->entries as $entry)
                        @php
                            $prefix = 'entries.'.$entry->id;
                            $selectedComment = old($prefix.'.comment_status', $entry->comment_status);
                        @endphp
                        <tr>
                            <td class="{{ $cellClass }} text-center text-ink-muted">{{ $entry->sort_order }}</td>
                            <td class="{{ $cellClass }} whitespace-nowrap font-medium">
                                {{ $entry->enquiry?->child_name }}
                            </td>
                            <td class="{{ $cellClass }}">
                                <input type="text" name="entries[{{ $entry->id }}][inter_marks]" value="{{ old($prefix.'.inter_marks', $entry->inter_marks) }}" maxlength="32" class="{{ $fieldClass }}">
                            </td>
                            <td class="{{ $cellClass }}">
                                <input type="text" name="entries[{{ $entry->id }}][english_ii_marks]" value="{{ old($prefix.'.english_ii_marks', $entry->english_ii_marks) }}" maxlength="32" class="{{ $fieldClass }}">
                            </td>
                            <td class="{{ $cellClass }}">
                                <input type="text" name="entries[{{ $entry->id }}][english_i_marks]" value="{{ old($prefix.'.english_i_marks', $entry->english_i_marks) }}" maxlength="32" class="{{ $fieldClass }}">
                            </td>
                            <td class="{{ $cellClass }}">
                                <input type="text" name="entries[{{ $entry->id }}][lat_marks]" value="{{ old($prefix.'.lat_marks', $entry->lat_marks) }}" maxlength="32" class="{{ $fieldClass }}">
                            </td>
                            <td class="{{ $cellClass }}">
                                <input type="text" name="entries[{{ $entry->id }}][father_occupation]" value="{{ old($prefix.'.father_occupation', $entry->father_occupation) }}" maxlength="255" class="{{ $fieldClass }}">
                            </td>
                            <td class="{{ $cellClass }}">
                                <div class="flex flex-col justify-center gap-2">
                                    <select
                                        name="entries[{{ $entry->id }}][comment_status]"
                                        class="comment-status-select {{ $fieldClass }}"
                                        data-entry-id="{{ $entry->id }}"
                                    >
                                        <option value="" @selected($selectedComment === null || $selectedComment === '')>— Select —</option>
                                        @foreach ($commentStatusLabels as $value => $label)
                                            <option value="{{ $value }}" @selected((string) $selectedComment === (string) $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input
                                        type="text"
                                        name="entries[{{ $entry->id }}][comment_other]"
                                        value="{{ old($prefix.'.comment_other', $entry->comment_other) }}"
                                        maxlength="2000"
                                        placeholder="Enter other comment details"
                                        class="comment-other-input {{ $fieldClass }}"
                                        data-entry-id="{{ $entry->id }}"
                                        @if ((string) $selectedComment !== $otherStatus) hidden @endif
                                    >
                                </div>
                            </td>
                            <td class="{{ $cellClass }}">
                                <div class="flex items-center justify-center">
                                    @include('lms.interviews.partials.record-actions', [
                                        'enquiry' => $entry->enquiry,
                                        'returnTo' => 'interviews',
                                        'interviewSessionId' => $session->id,
                                        'printUrl' => route('interviews.print', $session),
                                        'session' => $session,
                                        'entry' => $entry,
                                        'compact' => true,
                                    ])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover">
                    Save session
                </button>
                <a
                    href="{{ route('interviews.print', $session) }}"
                    target="_blank"
                    class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:border-accent hover:text-accent"
                >
                    Print sheet
                </a>
            </div>
        </x-lms.data-shell>
    </form>

    @foreach ($session->entries as $entry)
        @include('lms.interviews.partials.remove-from-sheet-form', [
            'session' => $session,
            'entry' => $entry,
        ])
    @endforeach

    <div class="mt-6 rounded-2xl border border-red-200 bg-red-50/60 px-5 py-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-red-900">
                Delete this sheet to move its applicants back to the start session list.
            </p>
            @include('lms.interviews.partials.delete-sheet-trigger', [
                'session' => $session,
                'variant' => 'button',
            ])
        </div>
    </div>

    <x-lms.confirm-modal />

    <script>
        (function () {
            const otherValue = @json($otherStatus);

            function syncOtherField(select) {
                const entryId = select.dataset.entryId;
                const otherInput = document.querySelector('.comment-other-input[data-entry-id="' + entryId + '"]');
                if (!otherInput) {
                    return;
                }
                const show = select.value === otherValue;
                otherInput.hidden = !show;
                if (!show) {
                    otherInput.value = '';
                }
            }

            document.querySelectorAll('.comment-status-select').forEach(function (select) {
                select.addEventListener('change', function () {
                    syncOtherField(select);
                });
            });
        })();
    </script>
@endsection
