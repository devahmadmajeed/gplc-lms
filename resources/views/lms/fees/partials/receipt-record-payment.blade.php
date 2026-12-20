@php
    $inModal = (bool) ($inModal ?? false);
    $showFineRow = old('fine_amount') !== null || filled(old('fine_reason'));
    $billingSemesterOptions = $billingSemesterOptions ?? [];
    $selectedBillingBatchId = $selectedBillingBatchId ?? null;
    $advanceBillingPanel = $advanceBillingPanel ?? ['show' => false];
    $activeFunds = $activeFunds ?? collect();
    $advanceStatusMessage = $advanceStatusMessage ?? session('status');
    $dueFormBaseUrl = $dueFormBaseUrl ?? '';
    $prepareAdvanceUrl = $prepareAdvanceUrl ?? '';
    $receiptsPageUrl = $receiptsPageUrl ?? '';
    $currentBatchId = $currentBatchId ?? null;
    $hasGbpDue = (bool) ($hasGbpDue ?? false);
    $outstandingGbpTotal = (int) ($outstandingGbpTotal ?? 0);
    $outstandingPkrTotal = (int) ($outstandingPkrTotal ?? $outstandingTotal ?? 0);
@endphp

<div
    class="mb-6 space-y-4"
    data-advance-receive-root
    x-data="{
        billingBatchId: @js($selectedBillingBatchId),
        loading: false,
        statusMessage: @js($advanceStatusMessage),
        csrf() {
            return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';
        },
        hostEl() {
            return this.$root.closest('[data-receive-fees-body]') || this.$root.parentElement;
        },
        async replaceHost(html) {
            const host = this.hostEl();
            if (!host) return;
            host.innerHTML = html;
            if (typeof Alpine !== 'undefined' && Alpine.initTree) {
                Alpine.initTree(host);
            }
        },
        async onSemesterChange() {
            const id = this.billingBatchId ? String(this.billingBatchId) : '';
            @if ($inModal)
                if (!@js($dueFormBaseUrl)) return;
                this.loading = true;
                try {
                    const url = new URL(@js($dueFormBaseUrl), window.location.origin);
                    if (id) url.searchParams.set('billing_batch_id', id);
                    const r = await fetch(url.toString(), {
                        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!r.ok) throw new Error('load failed');
                    await this.replaceHost(await r.text());
                } catch (e) {
                    this.statusMessage = 'Could not load fee lines for that semester.';
                    this.loading = false;
                }
            @else
                if (!@js($receiptsPageUrl)) return;
                const url = new URL(@js($receiptsPageUrl), window.location.origin);
                if (id) url.searchParams.set('billing_batch_id', id);
                else url.searchParams.delete('billing_batch_id');
                window.location.href = url.toString();
            @endif
        },
        async prepareAdvance(event) {
            event.preventDefault();
            const form = event.target;
            this.loading = true;
            try {
                const body = new FormData(form);
                @if ($inModal)
                    body.set('modal', '1');
                @endif
                const r = await fetch(form.action, {
                    method: 'POST',
                    body,
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrf(),
                    },
                    credentials: 'same-origin',
                    redirect: 'follow',
                });
                @if ($inModal)
                    if (!r.ok) throw new Error('prepare failed');
                    await this.replaceHost(await r.text());
                @else
                    if (r.redirected) {
                        window.location.href = r.url;
                        return;
                    }
                    window.location.reload();
                @endif
            } catch (e) {
                this.statusMessage = 'Could not post advance semester fees. Please try again.';
                this.loading = false;
            }
        },
    }"
>
    <div class="rounded-2xl border border-border bg-surface-muted/30 p-4 sm:p-5">
        <label class="block max-w-xl">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Bill semester</span>
            <select
                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-medium text-ink shadow-sm focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent disabled:cursor-not-allowed disabled:opacity-60"
                x-model="billingBatchId"
                @change="onSemesterChange()"
                :disabled="loading || {{ count($billingSemesterOptions) === 0 ? 'true' : 'false' }}"
            >
                <option value="">Current semester{{ $selectedStudentSemester ? ' — '.$selectedStudentSemester : '' }}</option>
                @foreach ($billingSemesterOptions as $opt)
                    <option value="{{ $opt['batch_id'] }}" @selected((int) ($selectedBillingBatchId ?? 0) === (int) $opt['batch_id'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </label>
    </div>

    @if (! empty($advanceBillingPanel['show']))
        <form
            method="post"
            action="{{ $prepareAdvanceUrl }}"
            class="space-y-3 rounded-2xl border border-border bg-surface-muted/20 p-4 sm:p-5"
            @if ($inModal)
                @submit="prepareAdvance($event)"
            @endif
        >
            @csrf
            <input type="hidden" name="billing_batch_id" value="{{ (int) ($advanceBillingPanel['batch_id'] ?? 0) }}">
            <input type="hidden" name="post_tuition" value="0">
            <div
                class="space-y-3"
                x-data="{
                    rows: [{ fee_fund_id: '', amount: '' }],
                    addRow() { this.rows.push({ fee_fund_id: '', amount: '' }); },
                    removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
                }"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Funds</span>
                    <button type="button" class="text-xs font-semibold text-accent hover:text-accent-hover" @click="addRow()">Add fund</button>
                </div>
                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid gap-3 sm:grid-cols-[1fr_8rem_auto]">
                        <select :name="'fund_rows['+idx+'][fee_fund_id]'" x-model="row.fee_fund_id" class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
                            <option value="">Select fund…</option>
                            @foreach ($activeFunds as $fund)
                                <option value="{{ $fund->id }}">{{ $fund->name }}</option>
                            @endforeach
                        </select>
                        <input :name="'fund_rows['+idx+'][amount]'" x-model="row.amount" type="text" inputmode="numeric" placeholder="Amount" class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm tabular-nums">
                        <button type="button" class="rounded-xl border border-border px-3 py-2 text-xs font-semibold text-ink-muted hover:bg-white" @click="removeRow(idx)">Remove</button>
                    </div>
                </template>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <label class="block max-w-xs">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Due date</span>
                    <input type="date" name="due_on" value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
                </label>
                <button
                    type="submit"
                    class="rounded-xl bg-ink px-5 py-2.5 text-sm font-semibold text-white hover:bg-ink/90 disabled:opacity-50"
                    :disabled="loading"
                >
                    Add funds
                </button>
            </div>
        </form>
    @endif
</div>

@if ($dueCharges->isEmpty())
    <p class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900">No open fee lines for this student.</p>
@endif

<form
        method="post"
        action="{{ route('fees.receipts.store') }}"
        class="space-y-6"
        x-data="{
            payTotal: 0,
            payTotalGbp: 0,
            gbpPaid: 0,
            gbpPkr: 0,
            pkrPaid: 0,
            hasGbpDue: @js($hasGbpDue),
            fineOpen: @js($showFineRow),
            payAlertOpen: false,
            payAlertTitle: '',
            payAlertMessage: '',
            fmt(n) {
                const v = Number(n);
                if (Number.isNaN(v)) return '0';
                return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Math.round(v));
            },
            gbpRateValue() {
                const el = this.$root.querySelector('.receipt-gbp-rate');
                if (!el) return 0;
                const raw = String(el.value ?? '').trim().replace(/,/g, '');
                if (raw === '') return 0;
                const v = parseFloat(raw);
                return Number.isNaN(v) || v <= 0 ? 0 : v;
            },
            formatGbpExact(n) {
                const v = Number(n);
                if (Number.isNaN(v)) return 'GBP 0';
                const rounded = Math.round(v * 100) / 100;
                if (Math.abs(rounded - Math.round(rounded)) < 0.001) {
                    return 'GBP ' + this.fmt(rounded);
                }
                return 'GBP ' + rounded.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },
            refreshDualAmounts() {
                const rate = this.gbpRateValue();
                this.$root.querySelectorAll('.receipt-dual-amount').forEach((el) => {
                    const amount = Math.round(parseFloat(el.getAttribute('data-amount') || '0'));
                    const currency = el.getAttribute('data-currency') || 'pkr';
                    const gbpEl = el.querySelector('.receipt-dual-gbp');
                    const pkrEl = el.querySelector('.receipt-dual-pkr');
                    if (!gbpEl || !pkrEl) return;
                    if (currency === 'gbp') {
                        gbpEl.textContent = 'GBP ' + this.fmt(amount);
                        pkrEl.textContent = rate > 0 ? 'PKR ' + this.fmt(Math.round(amount * rate)) : 'PKR —';
                    } else {
                        pkrEl.textContent = 'PKR ' + this.fmt(amount);
                        gbpEl.textContent = rate > 0 ? this.formatGbpExact(amount / rate) : 'GBP —';
                    }
                });
                this.$root.querySelectorAll('.receipt-pay-input').forEach((el) => {
                    const converted = el.parentElement?.querySelector('.receipt-pay-converted');
                    if (!converted) return;
                    const raw = String(el.value ?? '').trim().replace(/,/g, '');
                    const amount = raw === '' ? 0 : Math.round(parseFloat(raw));
                    const currency = el.getAttribute('data-currency') || 'pkr';
                    const nativeLabel = currency === 'gbp' ? 'GBP' : 'PKR';
                    if (Number.isNaN(amount) || amount <= 0) {
                        converted.textContent = nativeLabel;
                        return;
                    }
                    if (rate <= 0) {
                        converted.textContent = nativeLabel + ' ' + this.fmt(amount);
                        return;
                    }
                    converted.textContent = currency === 'gbp'
                        ? 'GBP ' + this.fmt(amount) + ' = PKR ' + this.fmt(Math.round(amount * rate))
                        : 'PKR ' + this.fmt(amount) + ' = ' + this.formatGbpExact(amount / rate);
                });
                const outstandingGbp = this.$root.querySelector('.receipt-outstanding-gbp');
                const outstandingPkr = this.$root.querySelector('.receipt-outstanding-pkr');
                if (outstandingGbp && outstandingPkr) {
                    let gbpNative = 0;
                    let pkrNative = 0;
                    this.$root.querySelectorAll('.receipt-pay-input').forEach((el) => {
                        const outstanding = Math.round(parseFloat(el.getAttribute('data-outstanding') || '0'));
                        if ((el.getAttribute('data-currency') || 'pkr') === 'gbp') {
                            gbpNative += outstanding;
                        } else {
                            pkrNative += outstanding;
                        }
                    });
                    if (rate > 0) {
                        outstandingGbp.textContent = this.formatGbpExact(gbpNative + (pkrNative / rate));
                        outstandingPkr.textContent = 'PKR ' + this.fmt(pkrNative + Math.round(gbpNative * rate));
                    } else {
                        outstandingGbp.textContent = 'GBP ' + this.fmt(gbpNative);
                        outstandingPkr.textContent = 'PKR ' + this.fmt(pkrNative);
                    }
                }
            },
            recalcPayTotal() {
                let pkr = 0;
                let gbp = 0;
                this.$root.querySelectorAll('.receipt-pay-input').forEach((el) => {
                    if (el.disabled) return;
                    const raw = String(el.value ?? '').trim().replace(/,/g, '');
                    if (raw === '') return;
                    const v = Math.round(parseFloat(raw));
                    if (Number.isNaN(v) || v <= 0) return;
                    if ((el.getAttribute('data-currency') || 'pkr') === 'gbp') {
                        gbp += v;
                    } else {
                        pkr += v;
                    }
                });
                this.$root.querySelectorAll('.receipt-fine-input').forEach((el) => {
                    if (el.disabled) return;
                    const raw = String(el.value ?? '').trim().replace(/,/g, '');
                    if (raw === '') return;
                    const v = Math.round(parseFloat(raw));
                    if (!Number.isNaN(v) && v > 0) pkr += v;
                });
                const rate = this.gbpRateValue();
                const gbpPkr = gbp > 0 && rate > 0 ? Math.round(gbp * rate) : 0;
                this.gbpPaid = gbp;
                this.pkrPaid = pkr;
                this.gbpPkr = gbpPkr;
                this.payTotal = Math.round(pkr + gbpPkr);
                this.payTotalGbp = rate > 0 ? (this.payTotal / rate) : 0;
                this.refreshDualAmounts();
            },
            openFine() {
                this.fineOpen = true;
                this.$nextTick(() => {
                    const amount = this.$refs.fineAmountInput;
                    if (amount) {
                        amount.disabled = false;
                        amount.focus();
                    }
                    const reason = this.$refs.fineReasonInput;
                    if (reason) reason.disabled = false;
                });
            },
            closeFine() {
                this.fineOpen = false;
                const amount = this.$refs.fineAmountInput;
                const reason = this.$refs.fineReasonInput;
                if (amount) {
                    amount.value = '';
                    amount.disabled = true;
                }
                if (reason) {
                    reason.value = '';
                    reason.disabled = true;
                }
                this.recalcPayTotal();
            },
            outstandingFor(el) {
                const fromData = parseFloat(el.getAttribute('data-outstanding') ?? '');
                if (!Number.isNaN(fromData)) return fromData;
                const fromMax = parseFloat(el.max ?? '');
                return Number.isNaN(fromMax) ? 0 : fromMax;
            },
            clampPayValue(max) {
                if (max <= 0) return '';
                return String(Math.round(max));
            },
            showPayAlert(title, message) {
                this.payAlertTitle = title;
                this.payAlertMessage = message;
                this.payAlertOpen = true;
            },
            closePayAlert() {
                this.payAlertOpen = false;
            },
            enforcePayInput(el, { alert: showAlert = false } = {}) {
                const max = this.outstandingFor(el);
                const raw = String(el.value ?? '').trim().replace(/,/g, '');
                const previous = String(el.dataset.lastValidPay ?? '').trim();
                const prevNum = previous === '' ? null : parseFloat(previous);

                if (raw === '') {
                    el.dataset.lastValidPay = '';
                    return true;
                }

                const v = Math.round(parseFloat(raw));
                if (Number.isNaN(v)) {
                    el.value = previous;
                    return false;
                }

                if (v < 0) {
                    el.value = '0';
                    el.dataset.lastValidPay = '0';
                    return false;
                }

                const maxWhole = Math.round(max);
                const normalized = String(v);
                if (normalized !== raw) {
                    el.value = normalized;
                }

                if (v > maxWhole) {
                    const label = el.getAttribute('data-line-label') || 'This fee line';
                    const prevWhole = prevNum === null ? null : Math.round(prevNum);
                    const wasWithinLimit = prevWhole === null || prevWhole <= maxWhole;
                    if (showAlert && wasWithinLimit) {
                        this.showPayAlert(label, `Outstanding is ${this.fmt(maxWhole)}. You cannot pay more than ${this.fmt(maxWhole)}.`);
                    }
                    const clamped = this.clampPayValue(maxWhole);
                    el.value = clamped;
                    el.dataset.lastValidPay = clamped;
                    return false;
                }

                el.dataset.lastValidPay = normalized;
                return true;
            },
            onPayInput(event) {
                const el = event.target;
                if (!el.matches('.receipt-pay-input')) return;
                this.enforcePayInput(el, { alert: true });
                this.recalcPayTotal();
            },
            validatePayInput(el) {
                return this.enforcePayInput(el, { alert: true });
            },
            validateAllPayInputs() {
                for (const el of this.$root.querySelectorAll('.receipt-pay-input')) {
                    if (!this.validatePayInput(el)) return false;
                }
                return true;
            },
            validateGbpRate() {
                this.recalcPayTotal();
                if (this.gbpRateValue() > 0) return true;
                this.showPayAlert('Pounds rate required', 'Enter the pounds rate in PKR so every fee can be shown in GBP and PKR.');
                const rate = this.$root.querySelector('.receipt-gbp-rate');
                if (rate) rate.focus();
                return false;
            },
            async submitReceipt(event) {
                event.preventDefault();
                const form = event.target;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        if (res.status === 422 && data.errors) {
                            const msg = Object.values(data.errors).flat().join('\n');
                            alert(msg || 'Please fix the errors and try again.');
                            return;
                        }
                        alert(data.message || 'Could not save receipt.');
                        return;
                    }
                    if (data.print_url) {
                        window.open(data.print_url, '_blank', 'noopener,noreferrer');
                    }
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                } catch {
                    form.submit();
                }
            },
        }"
        x-init="
            $root.querySelectorAll('.receipt-pay-input').forEach((el) => {
                el.dataset.lastValidPay = String(el.value ?? '').trim();
            });
            if (!fineOpen) {
                if ($refs.fineAmountInput) $refs.fineAmountInput.disabled = true;
                if ($refs.fineReasonInput) $refs.fineReasonInput.disabled = true;
            }
            recalcPayTotal();
        "
        @input="if ($event.target.matches('.receipt-pay-input')) onPayInput($event); else recalcPayTotal();"
        @change="recalcPayTotal()"
        @submit="
            if (!validateAllPayInputs()) { $event.preventDefault(); return; }
            if (!validateGbpRate()) { $event.preventDefault(); return; }
            @if (! $inModal)
                $event.preventDefault();
                submitReceipt($event);
            @endif
        "
    >
        <div
            x-show="payAlertOpen"
            x-cloak
            class="fixed inset-0 z-[80] flex items-center justify-center p-4"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="receipt-pay-alert-title"
            @keydown.escape.window="closePayAlert()"
        >
            <div class="absolute inset-0 bg-black/45" @click="closePayAlert()"></div>
            <div class="relative w-full max-w-md rounded-2xl border border-border bg-white p-6 shadow-float">
                <h3 id="receipt-pay-alert-title" class="text-lg font-semibold text-ink" x-text="payAlertTitle"></h3>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted" x-text="payAlertMessage"></p>
                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover"
                        @click="closePayAlert()"
                    >
                        OK
                    </button>
                </div>
            </div>
        </div>

        @csrf
        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
        <input type="hidden" name="after_store" value="{{ $inModal ? 'students' : 'receipts' }}">

        @if ($dueCharges->isNotEmpty())
            <div class="space-y-8">
                @foreach ($dueChargeSections as $section)
                    <section>
                        <h3 class="mb-1 text-sm font-semibold text-ink">{{ $section['label'] }}</h3>
                        @include('lms.fees.partials.receipt-charges-table', [
                            'charges' => $section['charges'],
                            'showOutstandingFooter' => $loop->last,
                            'outstandingTotal' => $outstandingTotal ?? 0,
                            'outstandingGbpTotal' => $outstandingGbpTotal,
                            'outstandingPkrTotal' => $outstandingPkrTotal,
                            'gbpRate' => old('gbp_rate_pkr'),
                        ])
                    </section>
                @endforeach
            </div>
        @endif

        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-4 sm:p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="block sm:col-span-2">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Pounds rate in PKR</span>
                    <input
                        type="text"
                        inputmode="decimal"
                        name="gbp_rate_pkr"
                        value="{{ old('gbp_rate_pkr') }}"
                        placeholder="e.g. 360"
                        autocomplete="off"
                        class="receipt-gbp-rate lms-no-number-spinner w-full max-w-xs rounded-xl border border-border bg-white px-3 py-2 text-right font-mono text-sm tabular-nums focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
                    >
                        <span class="mt-1 block text-xs text-ink-muted">1 GBP equals this many PKR. Every fee is shown in both GBP and PKR.</span>
                </label>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Paying now (GBP)</p>
                    <p class="mt-1 font-mono text-lg font-bold tabular-nums text-ink"><span x-text="formatGbpExact(payTotalGbp)"></span></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Paying now (PKR)</p>
                    <p class="mt-1 font-mono text-lg font-bold tabular-nums text-ink">PKR <span x-text="fmt(payTotal)"></span></p>
                </div>
            </div>
            @error('gbp_rate_pkr')
                <p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <button
                type="button"
                x-show="!fineOpen"
                x-cloak
                class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-2.5 text-sm font-semibold text-rose-900 transition hover:border-rose-300 hover:bg-rose-50"
                @click="openFine()"
            >
                <svg class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add fine
            </button>

            <div
                x-show="fineOpen"
                x-cloak
                class="flex flex-col gap-3 rounded-2xl border border-rose-200/80 bg-rose-50/40 p-3 sm:flex-row sm:items-end sm:gap-4 sm:p-4"
            >
                <label class="block shrink-0 sm:w-36">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Fine amount</span>
                    <input
                        type="text"
                        inputmode="numeric"
                        name="fine_amount"
                        x-ref="fineAmountInput"
                        value="{{ old('fine_amount') }}"
                        placeholder="500"
                        autocomplete="off"
                        @if (! $showFineRow) disabled @endif
                        class="receipt-fine-input lms-no-number-spinner w-full rounded-xl border border-border bg-white px-3 py-2 text-right font-mono text-sm tabular-nums focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
                    >
                </label>
                <label class="block min-w-0 flex-1">
                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Reason (optional)</span>
                    <input
                        type="text"
                        name="fine_reason"
                        x-ref="fineReasonInput"
                        value="{{ old('fine_reason') }}"
                        maxlength="255"
                        placeholder="e.g. Late fee, library penalty"
                        @if (! $showFineRow) disabled @endif
                        class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
                    >
                </label>
                <button
                    type="button"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center self-end rounded-xl border border-border bg-white text-ink-muted transition hover:bg-surface-muted hover:text-ink"
                    aria-label="Remove fine"
                    @click="closeFine()"
                >
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            @error('fine_amount')
                <p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
            @error('fine_reason')
                <p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-2 rounded-xl border border-accent/25 bg-accent-soft/40 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment total</p>
                <p class="mt-0.5 font-mono text-xl font-bold tabular-nums text-ink"><span x-text="formatGbpExact(payTotalGbp)"></span></p>
                <p class="mt-0.5 font-mono text-xl font-bold tabular-nums text-ink">PKR <span x-text="fmt(payTotal)"></span></p>
            </div>
        </div>

        @error('pay')
            <p class="text-sm font-medium text-red-700">{{ $message }}</p>
        @enderror

        <div class="grid gap-4 border-t border-border pt-4 sm:grid-cols-2">
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Receipt date (paid on)</span>
                <input type="date" name="paid_on" value="{{ old('paid_on', $defaultPaidOn ?? now()->toDateString()) }}" class="w-full max-w-xs rounded-xl border border-border px-3 py-2 text-sm" required>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Method</span>
                @include('lms.fees.partials.receipt-method-select')
            </label>
            @if (! $inModal)
                <label class="block sm:col-span-2">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Notes</span>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-border px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                </label>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-xl bg-accent px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover">Save and generate receipt</button>
            @if ($inModal)
                <button type="button" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:bg-surface-muted" @click="$dispatch('receive-fees-close')">Cancel</button>
            @else
                <a href="{{ route('fees.receipts.history') }}" class="rounded-xl border border-border px-4 py-2 text-xs font-semibold text-ink-muted hover:bg-surface-muted">View all receipts</a>
            @endif
        </div>
    </form>
