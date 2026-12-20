@php
    use App\Support\PakistanCnic;
    use App\Support\StudentContactPhones;

    /** @var \App\Models\Student|null $student */
    /** @var \Illuminate\Support\Collection<int, \App\Models\FeeFund>|iterable $feeFunds */
    $wizMode = $wizardMode ?? 'create';
    $studentMobilesForJs = StudentContactPhones::rowsForWizard(
        old('student_mobiles'),
        old('student_mobile', $student?->student_mobile ?? request('student_mobile')),
    );
    $parentMobilesForJs = StudentContactPhones::rowsForWizard(
        old('parent_mobiles'),
        old('parent_mobile', $student?->parent_mobile),
    );
    $wizConcession = old('concession_preview', $concessionWatchDefault ?? '');
    $wizConcessionPercent = old('concession_percent_preview', $concessionPercentWatchDefault ?? '');
    $wizTuition = old('tuition_preview', $tuitionWatchDefault ?? '');
    $installmentAmounts = $installmentAmounts ?? ['', '', ''];
    if (old('installment_preview') && is_array(old('installment_preview'))) {
        $installmentAmounts = collect(old('installment_preview'))
            ->map(fn ($row) => is_array($row) ? (string) ($row['amount'] ?? '') : '')
            ->pad(3, '')
            ->take(3)
            ->values()
            ->all();
    }
    $feeFunds = $feeFunds ?? collect();
    $fieldClass = 'w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $phoneFieldClass = 'w-full max-w-[10.5rem] rounded-lg border border-border bg-surface px-2.5 py-1.5 text-sm font-mono tabular-nums shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $eduFieldClass = 'lms-academic-record-field w-full min-w-[6.5rem] rounded-lg border border-border bg-surface px-2.5 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $eduSchoolFieldClass = 'lms-academic-record-field w-full min-w-0 rounded-lg border border-border bg-surface px-2.5 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted';
@endphp
<div
    x-data="studentWizard({
        educationRows: @js($prevEducationForJs),
        studentMobileRows: @js($studentMobilesForJs),
        parentMobileRows: @js($parentMobilesForJs),
        fundRows: @js($fundRowsForJs),
        feeFundOptions: @js(collect($feeFunds)->map(fn ($f) => ['id' => $f->id, 'name' => $f->name])->values()),
        tuitionWatch: @js($wizTuition),
        concessionWatch: @js($wizConcession),
        concessionPercentWatch: @js($wizConcessionPercent),
        installmentAmounts: @js($installmentAmounts),
        initialPhotoUrl: @js($initialPhotoUrl ?? null),
        checkRollUrl: @js(route('students.check-roll')),
        enrollmentId: @js($student?->currentEnrollment?->id),
        rollPrefix: @js(\App\Support\StudentRoll::prefix()),
        initialStep: @js((int) ($wizardInitialStep ?? 1)),
        allowQuickAdmission: @js($allowQuickAdmission ?? false),
    })"
    class="pb-4"
>
    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Please fix the following:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        x-ref="wizardForm"
        method="post"
        action="{{ $wizardAction }}"
        enctype="multipart/form-data"
    >
        @csrf
        @if (($wizardMethod ?? 'post') === 'put')
            @method('PUT')
        @endif
        @if ($wizMode === 'create' && request()->filled('enquiry_id'))
            <input type="hidden" name="from_enquiry_id" value="{{ request('enquiry_id') }}">
        @endif
        <input type="hidden" name="quick_admission" value="" x-ref="quickAdmissionInput">
        <input type="hidden" name="save_step" value="" x-ref="saveStepInput">

        <div class="grid gap-8 lg:grid-cols-[minmax(15rem,17.5rem)_minmax(0,1fr)] lg:items-start">
            {{-- Left column: photo + batch / date --}}
            <aside class="space-y-4 lg:sticky lg:top-24">
                <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
                    <div class="border-b border-border bg-surface-muted/50 px-4 py-3">
                        <p class="text-sm font-semibold text-ink">Profile &amp; class</p>
                    </div>
                    <div class="p-4">
                        <div class="relative mx-auto flex aspect-square w-full max-w-[12rem] items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-border bg-surface-muted/60 shadow-inner">
                            <img
                                x-show="photoPreviewUrl"
                                :src="photoPreviewUrl"
                                alt="Student photo preview"
                                class="absolute inset-0 h-full w-full object-cover"
                            >
                            <div x-show="!photoPreviewUrl" class="px-3 text-center text-xs text-ink-muted">
                                <span class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-surface text-ink-muted/80 ring-1 ring-border">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3A1.5 1.5 0 0 0 1.5 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008H12V8.25Z" />
                                    </svg>
                                </span>
                                Photo preview
                            </div>
                        </div>
                        <input
                            x-ref="photoInput"
                            type="file"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                            @change="bindPhotoPreview($event)"
                            class="mt-4 block w-full text-xs text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-accent"
                        >
                        <button
                            type="button"
                            @click="clearPhoto()"
                            class="mt-2 text-xs font-semibold text-ink-muted underline decoration-dotted hover:text-ink"
                        >
                            Remove photo
                        </button>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
                    <div class="border-b border-border bg-surface-muted/50 px-4 py-3">
                    </div>
                    <div class="space-y-4 p-4">
                        <label class="block">
                            <span class="{{ $labelClass }}">Batch</span>
                            <select
                                name="batch_id"
                                required
                                class="{{ $fieldClass }}"
                                @change="scheduleRollDuplicateCheck()"
                            >
                                <option value="" disabled @selected(! old('batch_id', $student?->currentEnrollment?->batch_id))>Select batch</option>
                                @foreach ($batches as $batch)
                                    <option value="{{ $batch->id }}" @selected((string) old('batch_id', $student?->currentEnrollment?->batch_id) === (string) $batch->id)>
                                        {{ $batch->displayLabel() }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="{{ $labelClass }}">Enrolled on</span>
                            <input
                                type="date"
                                name="enrolled_on"
                                value="{{ old('enrolled_on', $student?->currentEnrollment?->enrolled_on?->toDateString() ?? now()->toDateString()) }}"
                                required
                                class="{{ $fieldClass }}"
                            >
                        </label>
                    </div>
                </div>
            </aside>

            {{-- Right column: multi-step form --}}
            <div class="min-w-0 space-y-6">
                <nav aria-label="Admission sections">
                    <ol class="grid grid-cols-2 gap-2 xl:grid-cols-4">
                        @foreach ([
                            1 => 'Student info',
                            2 => 'Fee installments',
                            3 => 'Semester funds',
                            4 => 'Academic record',
                        ] as $num => $label)
                            <li class="min-w-0">
                                <button
                                    type="button"
                                    @click="goTo({{ $num }})"
                                    class="flex w-full items-center gap-2 rounded-xl border px-2.5 py-2.5 text-left text-xs font-medium transition sm:text-sm"
                                    :class="step === {{ $num }}
                                        ? 'border-accent bg-accent-soft text-accent ring-1 ring-accent/20'
                                        : (step > {{ $num }}
                                            ? 'border-border bg-surface-muted/70 text-ink'
                                            : 'border-border bg-surface text-ink-muted hover:border-border-strong')"
                                >
                                    <span
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold sm:h-8 sm:w-8 sm:text-xs"
                                        :class="step > {{ $num }} ? 'bg-accent text-white' : (step === {{ $num }} ? 'bg-accent text-white' : 'bg-surface-muted text-ink-muted')"
                                    >{{ $num }}</span>
                                    <span class="min-w-0 leading-tight">{{ $label }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </nav>

                {{-- Step 1: Student info --}}
                <div x-show="step === 1" data-wizard-step="1">
                    <x-lms.data-shell title="Step 1 · Student information">
                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-3 lg:gap-4">
                            <label class="block">
                                <span class="{{ $labelClass }}">Student name</span>
                                <input type="text" name="full_name" value="{{ old('full_name', $student?->full_name ?? request('full_name')) }}" required maxlength="255" class="{{ $fieldClass }}" placeholder="As on documents">
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Father name</span>
                                <input type="text" name="father_name" value="{{ old('father_name', $student?->father_name ?? request('father_name')) }}" required maxlength="255" class="{{ $fieldClass }}">
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Roll no.</span>
                                <input
                                    type="text"
                                    name="roll_no"
                                    value="{{ old('roll_no', $student?->currentEnrollment?->roll_no) }}"
                                    required
                                    maxlength="32"
                                    class="{{ $fieldClass }}"
                                    placeholder="{{ \App\Support\StudentRoll::prefix() }}105 or 105"
                                    @input="scheduleRollDuplicateCheck()"
                                >
                                <p x-show="rollDuplicateError" class="mt-1.5 text-xs font-medium text-red-700" x-text="rollDuplicateError"></p>
                            </label>

                            <label class="block">
                                <span class="{{ $labelClass }}">Date of birth</span>
                                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $student?->date_of_birth?->toDateString()) }}" data-lms-date-no-default="1" class="{{ $fieldClass }}">
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Email</span>
                                <input type="email" name="email" value="{{ old('email', $student?->email ?? request('email')) }}" maxlength="255" class="{{ $fieldClass }}" placeholder="student@example.com">
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Gender</span>
                                <select name="gender" required class="{{ $fieldClass }}">
                                    <option value="" disabled @selected(! old('gender', $student?->gender))>Select</option>
                                    <option value="male" @selected(old('gender', $student?->gender) === 'male')>Male</option>
                                    <option value="female" @selected(old('gender', $student?->gender) === 'female')>Female</option>
                                    <option value="other" @selected(old('gender', $student?->gender) === 'other')>Other</option>
                                    <option value="unspecified" @selected(old('gender', $student?->gender) === 'unspecified')>Prefer not to say</option>
                                </select>
                            </label>

                            <label class="block">
                                <span class="{{ $labelClass }}">Student CNIC</span>
                                <input
                                    type="text"
                                    name="cnic"
                                    value="{{ old('cnic', PakistanCnic::display($student?->cnic)) }}"
                                    maxlength="15"
                                    inputmode="numeric"
                                    class="{{ $fieldClass }} font-mono tabular-nums"
                                    placeholder="e.g. 35202-1234567-1"
                                    @input="formatCnicInput($event)"
                                    @blur="formatCnicInput($event)"
                                >
                            </label>
                            <div class="block">
                                <span class="{{ $labelClass }}">Student contact</span>
                                <div class="space-y-1.5">
                                    <template x-for="(row, idx) in studentMobileRows" :key="'student-mobile-' + idx">
                                        <div class="flex items-center gap-1.5">
                                            <input
                                                type="tel"
                                                :name="'student_mobiles[' + idx + '][number]'"
                                                x-model="row.number"
                                                maxlength="32"
                                                class="{{ $phoneFieldClass }}"
                                                placeholder="03001234567"
                                            >
                                            <button
                                                type="button"
                                                class="shrink-0 text-[11px] font-semibold text-red-700 underline decoration-dotted hover:text-red-900"
                                                x-show="studentMobileRows.length > 1"
                                                x-cloak
                                                @click="removeStudentMobileRow(idx)"
                                            >Remove</button>
                                        </div>
                                    </template>
                                    <button
                                        type="button"
                                        @click="addStudentMobileRow()"
                                        class="mt-0.5 text-[11px] font-semibold text-accent underline decoration-dotted hover:text-accent-hover"
                                    >
                                        + Add another
                                    </button>
                                </div>
                            </div>
                            <div class="block">
                                <span class="{{ $labelClass }}">Father contact</span>
                                <div class="space-y-1.5">
                                    <template x-for="(row, idx) in parentMobileRows" :key="'parent-mobile-' + idx">
                                        <div class="flex items-center gap-1.5">
                                            <input
                                                type="tel"
                                                :name="'parent_mobiles[' + idx + '][number]'"
                                                x-model="row.number"
                                                maxlength="32"
                                                class="{{ $phoneFieldClass }}"
                                                placeholder="03009876543"
                                            >
                                            <button
                                                type="button"
                                                class="shrink-0 text-[11px] font-semibold text-red-700 underline decoration-dotted hover:text-red-900"
                                                x-show="parentMobileRows.length > 1"
                                                x-cloak
                                                @click="removeParentMobileRow(idx)"
                                            >Remove</button>
                                        </div>
                                    </template>
                                    <button
                                        type="button"
                                        @click="addParentMobileRow()"
                                        class="mt-0.5 text-[11px] font-semibold text-accent underline decoration-dotted hover:text-accent-hover"
                                    >
                                        + Add another
                                    </button>
                                </div>
                            </div>

                            <label class="block lg:col-span-3">
                                <span class="{{ $labelClass }}">Home address</span>
                                <input type="text" name="address" value="{{ old('address', $student?->address) }}" maxlength="2000" class="{{ $fieldClass }}" placeholder="Street, area, city">
                            </label>

                            <label class="block lg:col-span-3">
                                <span class="{{ $labelClass }}">Person reference</span>
                                <input
                                    type="text"
                                    name="admission_no"
                                    value="{{ old('admission_no', $student?->admission_no) }}"
                                    maxlength="64"
                                    class="{{ $fieldClass }}"
                                    placeholder="Who referred this student (name / relation)"
                                    autocomplete="off"
                                >
                            </label>

                            <input type="hidden" name="reference_note" value="{{ old('reference_note', $student?->reference_note ?? '') }}">
                        </div>
                    </x-lms.data-shell>
                </div>

                {{-- Step 2: Fee installments --}}
                <div x-show="step === 2" data-wizard-step="2">
                    <x-lms.data-shell title="Step 2 · Main fee installments (GBP)" :content-overflow="true">
                        @if ($wizMode === 'edit' && ! empty($currentSemesterHeading))
                            <p class="mb-4 text-sm font-medium text-ink">
                                Current semester · <span class="text-ink-muted">{{ $currentSemesterHeading }}</span>
                            </p>
                        @endif
                        <input type="hidden" name="tuition_preview" x-bind:value="listedTuitionHidden()">
                        <input type="hidden" name="final_fee_preview" x-bind:value="payableAmount() > 0 ? payableAmount() : ''">

                        <div class="grid gap-3 md:grid-cols-3">
                            <label class="block md:col-span-1">
                                <span class="{{ $labelClass }}">Semester fee (GBP)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    x-model="tuitionWatch"
                                    @input="onTuitionOrConcessionChange()"
                                    class="{{ $fieldClass }}"
                                    placeholder="0.00"
                                >
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Concession (%)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    x-model="concessionPercentWatch"
                                    @input="onConcessionPercentInput()"
                                    class="{{ $fieldClass }}"
                                    placeholder="0"
                                >
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Concession (GBP)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    name="concession_preview"
                                    x-model="concessionWatch"
                                    @input="onConcessionAmountInput()"
                                    class="{{ $fieldClass }}"
                                    placeholder="0.00"
                                >
                            </label>
                        </div>

                        <p class="mt-3 text-sm font-medium text-ink">
                            Fee after concession: <span x-text="payableAmount() > 0 ? 'GBP ' + payableAmount().toFixed(2) : '—'"></span>
                        </p>

                        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <label class="block">
                                <span class="{{ $labelClass }}">Semester installment 1 (GBP)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    name="installment_preview[0][amount]"
                                    x-model="inst1"
                                    @input="onInstallmentInput()"
                                    class="{{ $fieldClass }} font-mono tabular-nums"
                                    placeholder="0.00"
                                >
                            </label>
                            <label class="block">
                                <span class="{{ $labelClass }}">Semester installment 2 (GBP)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    name="installment_preview[1][amount]"
                                    x-model="inst2"
                                    @input="onInstallmentInput()"
                                    class="{{ $fieldClass }} font-mono tabular-nums"
                                    placeholder="0.00"
                                >
                            </label>
                            <label class="block sm:col-span-2 lg:col-span-1">
                                <span class="{{ $labelClass }}">Semester installment 3 (GBP)</span>
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    name="installment_preview[2][amount]"
                                    x-model="inst3"
                                    @input="onInstallmentInput()"
                                    class="{{ $fieldClass }} font-mono tabular-nums"
                                    placeholder="0.00"
                                >
                            </label>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <p
                                class="text-sm"
                                :class="installmentBalanced() ? 'text-emerald-700' : 'text-red-700'"
                                x-show="payableAmount() > 0"
                                x-text="installmentSumStatus()"
                            ></p>
                            <button
                                type="button"
                                @click="resetInstallmentsToAuto()"
                                class="text-xs font-semibold text-accent underline decoration-dotted hover:text-accent-hover"
                            >
                                Reset to auto split
                            </button>
                        </div>
                    </x-lms.data-shell>
                </div>

                {{-- Step 3: Semester funds --}}
                <div x-show="step === 3" data-wizard-step="3">
                    <x-lms.data-shell title="Step 3 · Secondary funds (PKR)" :content-overflow="true">
                        @if ($wizMode === 'edit' && ! empty($currentSemesterHeading))
                            <p class="mb-4 text-sm font-medium text-ink">
                                Current semester · <span class="text-ink-muted">{{ $currentSemesterHeading }}</span>
                            </p>
                        @endif
                        <div class="space-y-4">
                            <template x-for="(row, idx) in fundRows" :key="row.uid">
                                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-end">
                                    <label class="block min-w-0">
                                        <span class="{{ $labelClass }}">
                                            Fund <span class="normal-case text-ink-muted" x-show="fundRows.length > 1" x-text="'#' + (idx + 1)"></span>
                                        </span>
                                        <select :name="'fund_rows[' + idx + '][fee_fund_id]'" x-model="row.fee_fund_id" class="{{ $fieldClass }}">
                                            <option value="">— Select fund —</option>
                                            @foreach ($feeFunds as $fund)
                                                <option value="{{ $fund->id }}">{{ $fund->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="block">
                                        <span class="{{ $labelClass }}">Amount (PKR)</span>
                                        <input
                                            type="text"
                                            inputmode="decimal"
                                            :name="'fund_rows[' + idx + '][amount]'"
                                            x-model="row.amount"
                                            class="{{ $fieldClass }} font-mono tabular-nums"
                                            placeholder="0.00"
                                            @keydown.up.prevent
                                            @keydown.down.prevent
                                        >
                                    </label>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-border px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50 sm:mb-0.5"
                                        x-show="fundRows.length > 1"
                                        x-cloak
                                        @click="removeFundRow(idx)"
                                    >Remove</button>
                                </div>
                            </template>
                            <button type="button" @click="addFundRow()" class="inline-flex items-center gap-2 rounded-xl border border-dashed border-border bg-surface-muted/40 px-4 py-2.5 text-sm font-semibold text-accent hover:border-accent hover:bg-accent-soft">
                                <span class="text-lg leading-none" aria-hidden="true">+</span>
                                Add semester fund
                            </button>
                        </div>
                    </x-lms.data-shell>
                </div>

                {{-- Step 4: Academic record (prior education) --}}
                <div x-show="step === 4" data-wizard-step="4">
                    <x-lms.data-shell title="Step 4 · Academic record">
                        <div class="lms-academic-record-block space-y-3">
                            <div class="rounded-xl border border-border bg-surface-muted/30 px-3 py-2.5">
                                <div class="lms-academic-record-line text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                                    <span>School</span>
                                    <span>Degree</span>
                                    <span>Year</span>
                                    <span>Grade</span>
                                    <span>Roll</span>
                                    <span>Reg.</span>
                                </div>
                            </div>
                            <template x-for="(row, idx) in educationRows" :key="row.uid">
                                <div class="rounded-xl border border-border bg-surface-muted/25 px-3 py-3">
                                    <div class="lms-academic-record-line">
                                        <label class="lms-academic-record-school block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">School / institute</span>
                                            <input type="text" :name="'prev_education[' + idx + '][institute_name]'" x-model="row.institute_name" maxlength="255" class="{{ $eduSchoolFieldClass }}" placeholder="School" :title="row.institute_name">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">Degree</span>
                                            <input type="text" :name="'prev_education[' + idx + '][degree]'" x-model="row.degree" maxlength="255" class="{{ $eduFieldClass }}" placeholder="Degree">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">Year</span>
                                            <input type="text" :name="'prev_education[' + idx + '][year]'" x-model="row.year" maxlength="32" class="{{ $eduFieldClass }}" placeholder="Year">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">Grade</span>
                                            <input type="text" :name="'prev_education[' + idx + '][grade_or_marks]'" x-model="row.grade_or_marks" maxlength="64" class="{{ $eduFieldClass }}" placeholder="Grade">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">Roll no.</span>
                                            <input type="text" :name="'prev_education[' + idx + '][roll_no]'" x-model="row.roll_no" maxlength="64" class="{{ $eduFieldClass }} lms-roll-no" placeholder="PLC-261001">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="{{ $labelClass }} sr-only">Reg. no.</span>
                                            <input type="text" :name="'prev_education[' + idx + '][reg_no]'" x-model="row.reg_no" maxlength="64" class="{{ $eduFieldClass }}" placeholder="Reg.">
                                        </label>
                                    </div>

                                    <div class="lms-academic-record-exam-type mt-3 border-t border-border/60 pt-3">
                                        <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Exam type</span>
                                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                                            @foreach (\App\Models\StudentPreviousEducation::examTypeOptions() as $value => $label)
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-ink">
                                                    <input
                                                        type="radio"
                                                        class="h-4 w-4 border-border text-accent focus:ring-accent/30"
                                                        :name="'prev_education[' + idx + '][completion_status]'"
                                                        value="{{ $value }}"
                                                        x-model="row.completion_status"
                                                    >
                                                    {{ $label }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="mt-3" x-show="educationRows.length > 1" x-cloak>
                                        <button
                                            type="button"
                                            class="text-sm font-semibold text-red-700 underline decoration-dotted hover:text-red-900"
                                            @click="removeEducationRow(idx)"
                                        >Remove this record</button>
                                    </div>

                                    <div class="lms-academic-record-file-row mt-3 border-t border-border/60 pt-3">
                                        <span class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Certificate</span>
                                        <input type="hidden" :name="'prev_education[' + idx + '][keep_certificate_path]'" :value="row.keep_certificate_path || ''">
                                        <input
                                            type="file"
                                            :name="'prev_education[' + idx + '][certificate]'"
                                            accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg"
                                            class="lms-file-input lms-academic-record-file-input rounded-lg"
                                            @change="onEducationCertificateChange(idx, $event)"
                                        >
                                        <p class="truncate text-xs text-ink-muted" x-show="row.certificate_name" x-text="row.certificate_name"></p>
                                    </div>
                                </div>
                            </template>
                            <button type="button" @click="addEducationRow()" class="mt-2 inline-flex items-center gap-2 text-xs font-semibold text-accent underline decoration-dotted hover:text-accent-hover">
                                + Add another academic record
                            </button>
                        </div>

                        <label class="mt-6 flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface px-4 py-3 text-sm">
                            <input type="checkbox" name="admission_confirm" value="1" class="mt-0.5 h-4 w-4 rounded border-border text-accent focus:ring-accent/30" required @checked(old('admission_confirm', $wizMode === 'edit'))>
                            <span class="text-ink">I confirm these details are correct and the student may be enrolled in the selected batch.</span>
                        </label>
                    </x-lms.data-shell>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-6">
                    <a href="{{ $cancelUrl }}" class="rounded-xl border border-border bg-surface px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Cancel</a>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            x-show="allowQuickAdmission && step === 1"
                            x-cloak
                            @click="submitQuickAdmission()"
                            class="rounded-xl border border-indigo-300 bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-900 shadow-sm transition hover:bg-indigo-100"
                        >Save &amp; print enrollment slip</button>
                        <button type="button" x-show="step > 1" x-cloak @click="prev()" class="rounded-xl border border-border bg-surface px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Back</button>
                        <button
                            type="button"
                            x-show="step < total"
                            x-cloak
                            @click="saveCurrentStep()"
                            class="rounded-xl border border-border bg-surface px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong"
                        >Save</button>
                        <button type="button" x-show="step < total" x-cloak @click="next()" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">Continue</button>
                        <button type="button" x-show="step === total" x-cloak @click="submitForm()" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">{{ $submitButtonLabel }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
