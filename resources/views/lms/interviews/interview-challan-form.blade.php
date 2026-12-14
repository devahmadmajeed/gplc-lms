@php
    $isEdit = isset($enquiryChallan);
    $feeDefaults = $feeDefaults ?? [];
@endphp

<div class="mb-6">
    <a href="{{ route('interviews.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to interviews</a>
</div>

<x-lms.data-shell :title="$isEdit ? 'Edit interview challan' : 'Generate interview challan'">
    <p class="mb-4 text-sm text-ink-muted">
        Enter applicant details manually. The printed challan shows class as <strong class="text-ink">{{ \App\Models\EnquiryChallan::INTERVIEW_PRINT_CLASS }}</strong> and roll no. as <strong class="text-ink">{{ \App\Models\EnquiryChallan::INTERVIEW_PRINT_ROLL }}</strong>.
    </p>

    <form
        method="post"
        action="{{ $isEdit ? route('interviews.challans.update', $enquiryChallan) : route('interviews.challans.store') }}"
        target="_blank"
        class="grid max-w-3xl gap-4"
        x-data="{ challanTotal: 0, fmtMoney(n) { const v = Number(n); if (Number.isNaN(v)) return '0'; return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Math.round(v)); } }"
        x-init="
            const recalc = () => {
                let sum = 0;
                $el.querySelectorAll('.challan-fee-input').forEach((input) => {
                    const raw = String(input.value ?? '').trim();
                    if (raw === '') return;
                    const v = Math.round(parseFloat(raw));
                    if (Number.isNaN(v)) return;
                    const whole = Math.max(0, v);
                    if (String(whole) !== raw) {
                        input.value = String(whole);
                    }
                    sum += whole;
                });
                challanTotal = sum;
            };
            recalc();
            $el.addEventListener('input', (e) => { if (e.target.matches('.challan-fee-input')) recalc(); });
            $el.addEventListener('change', (e) => { if (e.target.matches('.challan-fee-input')) recalc(); });
        "
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Applicant name</span>
                <input
                    type="text"
                    name="applicant_name"
                    value="{{ old('applicant_name', $isEdit ? ($enquiryChallan->applicant_name ?? $enquiryChallan->displayApplicantName()) : null) }}"
                    required
                    maxlength="255"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Father name <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                <input
                    type="text"
                    name="father_name"
                    value="{{ old('father_name', $isEdit ? $enquiryChallan->father_name : null) }}"
                    maxlength="255"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
            </label>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Challan no.</span>
                <input
                    type="text"
                    name="challan_no"
                    value="{{ old('challan_no', $isEdit ? $enquiryChallan->challan_no : null) }}"
                    required
                    maxlength="64"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment due date</span>
                <input
                    type="date"
                    name="due_on"
                    required
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    value="{{ old('due_on', $isEdit ? $enquiryChallan->due_on?->toDateString() : now()->toDateString()) }}"
                >
            </label>
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Registration fee</span><input type="number" step="1" min="0" name="registration_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('registration_fee', $feeDefaults['registration_fee'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition fee</span><input type="number" step="1" min="0" name="tuition_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('tuition_fee', $feeDefaults['tuition_fee'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">College fund</span><input type="number" step="1" min="0" name="college_fund" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('college_fund', $feeDefaults['college_fund'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">PU fee</span><input type="number" step="1" min="0" name="pu_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('pu_fee', $feeDefaults['pu_fee'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Pakistan Bar Council fee</span><input type="number" step="1" min="0" name="pakistan_bar_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('pakistan_bar_fee', $feeDefaults['pakistan_bar_fee'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fine</span><input type="number" step="1" min="0" name="fine" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('fine', $feeDefaults['fine'] ?? 0))"></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Exam fee</span><input type="number" step="1" min="0" name="exam_fee" class="challan-fee-input w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" value="@moneyinput(old('exam_fee', $feeDefaults['exam_fee'] ?? 0))"></label>
            <div class="flex flex-col justify-end rounded-xl border border-accent/25 bg-accent-soft/40 px-4 py-3 md:col-span-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Total</p>
                <p class="mt-0.5 font-mono text-xl font-bold tabular-nums text-ink" x-text="fmtMoney(challanTotal)"></p>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 border-t border-border pt-4">
            <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                {{ $isEdit ? 'Save changes & print' : 'Save & print challan' }}
            </button>
            <a href="{{ route('interviews.challans.create') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Cancel</a>
        </div>
    </form>
</x-lms.data-shell>

@include('lms.interviews.partials.interview-challan-saved-list', [
    'savedChallans' => $savedChallans,
    'search' => $search ?? '',
    'activeChallanId' => $isEdit ? $enquiryChallan->id : null,
])
