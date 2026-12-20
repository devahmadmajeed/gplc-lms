@php
    $offerLetterErrorFields = ['applicant_id', 'cnic', 'offered_on', 'payment_due_on', 'programme', 'salutation', 'email'];
    $offerLetterHasErrors = $errors->hasAny($offerLetterErrorFields);
    $offerLetterActionTemplate = route('enquiries.offer-letter', ['enquiry' => '__ENQUIRY__']);
    $offerLetterDownloadTemplate = route('enquiries.offer-letter.download', ['enquiry' => '__ENQUIRY__']);
    $offerLetterEmailTemplate = route('enquiries.offer-letter.email', ['enquiry' => '__ENQUIRY__']);
@endphp

<div
    x-data="{
        open: @js($offerLetterHasErrors),
        previewOpen: false,
        showErrors: @js($offerLetterHasErrors),
        enquiryId: @js(old('offer_letter_enquiry')),
        applicantName: @js(old('offer_letter_applicant_name', '')),
        dateOfBirth: @js(old('offer_letter_date_of_birth', '')),
        applicantEmail: '',
        applicantId: @js(old('applicant_id', '')),
        actionTemplate: @js($offerLetterActionTemplate),
        downloadTemplate: @js($offerLetterDownloadTemplate),
        emailTemplate: @js($offerLetterEmailTemplate),
        generating: false,
        downloading: false,
        emailing: false,
        previewHtml: '',
        filename: 'offer-letter.pdf',
        statusMessage: '',
        statusError: '',
        fieldErrors: [],
        letterFields: {},
        openFor(detail) {
            this.enquiryId = detail.id;
            this.applicantName = detail.name || '';
            this.dateOfBirth = detail.dob || '';
            this.applicantEmail = detail.email || '';
            this.applicantId = detail.applicationNumber || '';
            this.showErrors = false;
            this.fieldErrors = [];
            this.statusMessage = '';
            this.statusError = '';
            this.previewOpen = false;
            this.previewHtml = '';
            this.open = true;
        },
        close() {
            this.open = false;
            this.previewOpen = false;
        },
        closePreview() {
            this.previewOpen = false;
        },
        formAction() {
            return this.routeFor(this.actionTemplate);
        },
        downloadAction() {
            return this.routeFor(this.downloadTemplate);
        },
        emailAction() {
            return this.routeFor(this.emailTemplate);
        },
        routeFor(template) {
            if (! this.enquiryId) {
                return '#';
            }
            return template.replace('__ENQUIRY__', this.enquiryId);
        },
        csrfToken() {
            return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';
        },
        letterFormData() {
            const body = new FormData();
            body.append('_token', this.csrfToken());
            Object.entries(this.letterFields).forEach(([name, value]) => {
                body.append(name, value ?? '');
            });
            return body;
        },
        collectErrors(payload) {
            if (! payload || typeof payload !== 'object' || ! payload.errors) {
                return [payload?.message || 'The offer letter could not be generated.'];
            }
            return Object.values(payload.errors).flat();
        },
        async generate(event) {
            this.generating = true;
            this.fieldErrors = [];
            this.showErrors = false;
            const form = event.target;
            const body = new FormData(form);
            this.letterFields = Object.fromEntries(body.entries());
            try {
                const response = await fetch(this.formAction(), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body,
                });
                const payload = await response.json().catch(() => ({}));
                if (! response.ok) {
                    this.fieldErrors = this.collectErrors(payload);
                    this.showErrors = true;
                    return;
                }
                this.previewHtml = payload.html || '';
                this.applicantEmail = payload.email || this.applicantEmail;
                this.filename = payload.filename || 'offer-letter.pdf';
                this.statusMessage = '';
                this.statusError = '';
                this.open = false;
                this.previewOpen = true;
            } catch (error) {
                this.fieldErrors = ['The offer letter preview could not be loaded.'];
                this.showErrors = true;
            } finally {
                this.generating = false;
            }
        },
        async downloadLetter() {
            this.downloading = true;
            this.statusError = '';
            try {
                const response = await fetch(this.downloadAction(), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/pdf',
                        'X-CSRF-TOKEN': this.csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: this.letterFormData(),
                });
                if (! response.ok) {
                    this.statusError = 'The offer letter could not be downloaded.';
                    return;
                }
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = this.filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);
            } catch (error) {
                this.statusError = 'The offer letter could not be downloaded.';
            } finally {
                this.downloading = false;
            }
        },
        async emailLetter() {
            if (! this.applicantEmail) {
                this.statusError = 'This applicant has no email address.';
                return;
            }
            this.emailing = true;
            this.statusMessage = '';
            this.statusError = '';
            try {
                const response = await fetch(this.emailAction(), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: this.letterFormData(),
                });
                const payload = await response.json().catch(() => ({}));
                if (! response.ok) {
                    this.statusError = this.collectErrors(payload)[0] || 'The offer letter could not be emailed.';
                    return;
                }
                this.statusMessage = payload.message || ('Offer letter emailed to ' + this.applicantEmail + '.');
            } catch (error) {
                this.statusError = 'The offer letter could not be emailed.';
            } finally {
                this.emailing = false;
            }
        },
    }"
    @open-offer-letter.window="openFor($event.detail)"
    @keydown.escape.window="close()"
>
    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[80] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="offer-letter-title"
    >
        <div class="absolute inset-0 bg-black/45" @click="close()"></div>
        <form
            method="post"
            x-bind:action="formAction()"
            class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-border bg-white p-6 shadow-float"
            @submit.prevent="generate($event)"
        >
            @csrf
            <input type="hidden" name="offer_letter_enquiry" :value="enquiryId">
            <input type="hidden" name="offer_letter_applicant_name" :value="applicantName">
            <input type="hidden" name="offer_letter_date_of_birth" :value="dateOfBirth">

            <h3 id="offer-letter-title" class="text-lg font-semibold text-ink">Generate offer letter</h3>
            <p class="mt-1 text-sm text-ink-muted">
                <span class="font-medium text-ink" x-text="applicantName"></span>
                <span x-show="dateOfBirth"> · DOB <span x-text="dateOfBirth"></span></span>
            </p>

            @if ($offerLetterHasErrors)
                <ul x-show="showErrors && fieldErrors.length === 0" class="mt-4 list-inside list-disc rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($offerLetterErrorFields as $field)
                        @error($field)
                            <li>{{ $message }}</li>
                        @enderror
                    @endforeach
                </ul>
            @endif

            <ul x-show="showErrors && fieldErrors.length > 0" class="mt-4 list-inside list-disc rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <template x-for="error in fieldErrors" :key="error">
                    <li x-text="error"></li>
                </template>
            </ul>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="block sm:col-span-1">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Application number</span>
                    <input name="applicant_id" x-bind:value="applicantId" required maxlength="32" readonly class="w-full rounded-xl border border-border bg-surface-muted px-3 py-2 font-mono text-sm outline-none">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Title</span>
                    <select name="salutation" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        <option value="Mr" @selected(old('salutation', 'Mr') === 'Mr')>Mr</option>
                        <option value="Ms" @selected(old('salutation') === 'Ms')>Ms</option>
                    </select>
                </label>
                <label class="block sm:col-span-2">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">CNIC No.</span>
                    <input name="cnic" value="{{ old('cnic') }}" required maxlength="32" placeholder="35202-6601926-9" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Offer letter date</span>
                    <input type="date" name="offered_on" value="{{ old('offered_on', now()->toDateString()) }}" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Last date of payment</span>
                    <input type="date" name="payment_due_on" value="{{ old('payment_due_on') }}" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                </label>
                <label class="block sm:col-span-2">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Programme</span>
                    <select name="programme" required class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        <option value="" @selected(old('programme') === null || old('programme') === '')>Select programme</option>
                        @foreach (\App\Support\AdmissionOfferLetter::programmes() as $value => $programme)
                            <option value="{{ $value }}" @selected(old('programme') === $value)>{{ $programme['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink" @click="close()">Cancel</button>
                <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-hover" x-bind:disabled="generating">
                    <span x-text="generating ? 'Generating…' : 'Generate offer letter'"></span>
                </button>
            </div>
        </form>
    </div>

    <div
        x-show="previewOpen"
        x-cloak
        class="fixed inset-0 z-[90] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="offer-letter-preview-title"
    >
        <div class="absolute inset-0 bg-black/45" @click="closePreview()"></div>
        <div class="offer-letter-preview-dialog relative flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-float" style="max-height: 92vh;">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                <div>
                    <h3 id="offer-letter-preview-title" class="text-lg font-semibold text-ink">Offer letter preview</h3>
                    <p class="mt-1 text-sm text-ink-muted">
                        <span class="font-medium text-ink" x-text="applicantName"></span>
                        <span x-show="applicantEmail"> · <span x-text="applicantEmail"></span></span>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink" @click="downloadLetter()" x-bind:disabled="downloading">
                        <span x-text="downloading ? 'Downloading…' : 'Download'"></span>
                    </button>
                    <button type="button" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-60" @click="emailLetter()" x-bind:disabled="emailing || ! applicantEmail">
                        <span x-text="emailing ? 'Sending…' : 'Email'"></span>
                    </button>
                    <button type="button" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink" @click="closePreview()">Close</button>
                </div>
            </div>
            <p x-show="! applicantEmail" class="border-b border-amber-200 bg-amber-50 px-5 py-2 text-sm text-amber-950">This applicant has no email address, so the letter can be downloaded only.</p>
            <p x-show="statusMessage" class="border-b border-emerald-200 bg-emerald-50 px-5 py-2 text-sm text-emerald-900" x-text="statusMessage"></p>
            <p x-show="statusError" class="border-b border-red-200 bg-red-50 px-5 py-2 text-sm text-red-800" x-text="statusError"></p>
            <iframe class="offer-letter-preview-frame h-[70vh] w-full bg-slate-100" title="Offer letter preview" style="display: block; width: 100%; height: 70vh; min-height: 70vh; border: 0;" x-bind:srcdoc="previewHtml"></iframe>
        </div>
    </div>
</div>
