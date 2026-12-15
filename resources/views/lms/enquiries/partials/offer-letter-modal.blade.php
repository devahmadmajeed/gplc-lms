@php
    $offerLetterErrorFields = ['applicant_id', 'cnic', 'offered_on', 'payment_due_on', 'programme', 'salutation'];
    $offerLetterHasErrors = $errors->hasAny($offerLetterErrorFields);
    $offerLetterActionTemplate = route('enquiries.offer-letter', ['enquiry' => '__ENQUIRY__']);
@endphp

<div
    x-data="{
        open: @js($offerLetterHasErrors),
        showErrors: @js($offerLetterHasErrors),
        enquiryId: @js(old('offer_letter_enquiry')),
        applicantName: @js(old('offer_letter_applicant_name', '')),
        dateOfBirth: @js(old('offer_letter_date_of_birth', '')),
        actionTemplate: @js($offerLetterActionTemplate),
        openFor(detail) {
            this.enquiryId = detail.id;
            this.applicantName = detail.name || '';
            this.dateOfBirth = detail.dob || '';
            this.showErrors = false;
            this.open = true;
        },
        close() {
            this.open = false;
        },
        formAction() {
            if (! this.enquiryId) {
                return '#';
            }
            return this.actionTemplate.replace('__ENQUIRY__', this.enquiryId);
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
                <ul x-show="showErrors" class="mt-4 list-inside list-disc rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($offerLetterErrorFields as $field)
                        @error($field)
                            <li>{{ $message }}</li>
                        @enderror
                    @endforeach
                </ul>
            @endif

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="block sm:col-span-1">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Applicant ID</span>
                    <input name="applicant_id" value="{{ old('applicant_id') }}" required maxlength="32" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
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
                <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-hover">Generate offer letter</button>
            </div>
        </form>
    </div>
</div>
