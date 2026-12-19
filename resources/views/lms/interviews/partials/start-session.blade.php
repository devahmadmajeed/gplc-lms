<form
    id="interview-start-form"
    method="post"
    action="{{ route('interviews.store') }}"
    class="hidden"
>
    @csrf
    <input type="hidden" name="interviewed_on" id="interview-start-date-hidden" value="{{ old('interviewed_on', $defaultInterviewDate ?? now()->toDateString()) }}">
    <div id="interview-start-ids"></div>
</form>

<x-lms.data-shell title="Start new interview session">
    <div class="mb-4">
        <label class="block sm:w-48">
            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview date</span>
            <input
                type="date"
                id="interview-start-date"
                value="{{ old('interviewed_on', $defaultInterviewDate ?? now()->toDateString()) }}"
                class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
        </label>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 font-semibold text-amber-950">Re-interview</span>
            <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-1 font-semibold text-sky-950">Not interviewed</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('enquiries.create', ['return' => 'interviews']) }}" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                New applicant
            </a>
            <a href="{{ route('interviews.challans.create') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:border-accent hover:text-accent">
                Generate challan
            </a>
            <button
                type="button"
                id="interview-select-reinterview-btn"
                class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink shadow-sm hover:bg-surface-muted"
            >
                Select re-interview
            </button>
            <button
                type="button"
                id="interview-start-session-btn"
                class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                disabled
            >
                Start interview session
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
                <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <th class="w-10 pb-3 pr-3">
                        <input
                            type="checkbox"
                            id="interview-select-all"
                            class="h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                            aria-label="Select all applicants"
                        >
                    </th>
                    <th class="pb-3 pr-4">App. no.</th>
                    <th class="pb-3 pr-4">Applicant</th>
                    <th class="pb-3 pr-4">Father</th>
                    <th class="pb-3 pr-4">Mobile</th>
                    <th class="pb-3 pr-4">Category</th>
                    <th class="pb-3 pr-4">Inter marks</th>
                    <th class="pb-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="text-ink">
                @forelse ($sessionApplicants as $row)
                    @php
                        $enquiry = $row['enquiry'];
                        $isReInterview = ($row['kind'] ?? '') === 're_interview';
                    @endphp
                    <tr class="border-b border-border/80 last:border-0">
                        <td class="py-3 pr-3">
                            <input
                                type="checkbox"
                                class="interview-applicant-pick h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                                value="{{ $enquiry->id }}"
                                data-kind="{{ $row['kind'] }}"
                                aria-label="Select {{ $enquiry->child_name }}"
                            >
                        </td>
                        <td class="py-3 pr-4 font-mono font-medium">{{ $enquiry->application_number ?: '—' }}</td>
                        <td class="py-3 pr-4 font-medium">{{ $enquiry->child_name }}</td>
                        <td class="py-3 pr-4 text-ink-muted">{{ $enquiry->father_name ?: '—' }}</td>
                        <td class="py-3 pr-4 font-mono text-ink-muted">{{ $enquiry->mobile ?? '—' }}</td>
                        <td class="py-3 pr-4">
                            @if ($isReInterview)
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-950">{{ $row['kind_label'] }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-950">{{ $row['kind_label'] }}</span>
                            @endif
                        </td>
                        <td class="py-3 pr-4 text-ink-muted">{{ $enquiry->inter_marks_total ?? '—' }}</td>
                        <td class="py-3 text-right whitespace-nowrap">
                            @include('lms.enquiries.partials.applicant-actions', ['enquiry' => $enquiry, 'returnTo' => 'interviews'])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-sm text-ink-muted">
                            No applicants ready for interview. Use <strong class="text-ink">New applicant</strong> or mark previous sessions as <strong class="text-ink">Re-interview</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-lms.data-shell>

<script>
    (function () {
        const picks = () => Array.from(document.querySelectorAll('.interview-applicant-pick'));
        const startBtn = document.getElementById('interview-start-session-btn');
        const selectAll = document.getElementById('interview-select-all');
        const selectReInterviewBtn = document.getElementById('interview-select-reinterview-btn');
        const form = document.getElementById('interview-start-form');
        const idsWrap = document.getElementById('interview-start-ids');
        const dateInput = document.getElementById('interview-start-date');
        const dateHidden = document.getElementById('interview-start-date-hidden');

        function refresh() {
            const selected = picks().filter((el) => el.checked);
            if (startBtn) {
                startBtn.disabled = selected.length === 0;
            }
            if (selectAll) {
                const visible = picks();
                selectAll.checked = visible.length > 0 && visible.every((el) => el.checked);
                selectAll.indeterminate = selected.length > 0 && !selectAll.checked;
            }
        }

        picks().forEach((el) => el.addEventListener('change', refresh));

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                picks().forEach((el) => { el.checked = selectAll.checked; });
                refresh();
            });
        }

        if (selectReInterviewBtn) {
            selectReInterviewBtn.addEventListener('click', function () {
                picks().forEach((el) => {
                    el.checked = el.dataset.kind === 're_interview';
                });
                refresh();
            });
        }

        if (dateInput && dateHidden) {
            dateInput.addEventListener('change', function () {
                dateHidden.value = dateInput.value;
            });
        }

        if (startBtn && form && idsWrap) {
            startBtn.addEventListener('click', function () {
                const selected = picks().filter((el) => el.checked);
                if (selected.length === 0) {
                    return;
                }
                if (dateInput && dateHidden) {
                    dateHidden.value = dateInput.value;
                }
                idsWrap.innerHTML = '';
                selected.forEach((el) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'enquiry_ids[]';
                    input.value = el.value;
                    idsWrap.appendChild(input);
                });
                form.submit();
            });
        }

        refresh();
    })();
</script>

@include('lms.enquiries.partials.offer-letter-modal')
