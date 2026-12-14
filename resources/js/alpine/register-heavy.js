import {
    newUid,
    LMS_STUDENT_SEARCH_DEBOUNCE_MS,
    LMS_STUDENT_SEARCH_MIN_LENGTH,
    lmsRequestUrl,
    rollLabelFromRow,
    feePickerRowLabel,
    feePickerRowPrimary,
    feePickerRowOutstanding,
    filterRowsByStudentQuery,
    parseMoneyToCents,
    parseMoneyAmount,
    formatMoneyAmount,
    formatPakistanCnic,
    plcRollSummary,
    centsToWholeRupeesStr,
    splitSemesterTuitionThreeWayCents,
    lmsCsrfToken,
    lmsShowAjaxToast,
    lmsClearFormFieldErrors,
    lmsShowFormFieldErrors,
} from '../lms/shared-utils.js';

export function registerHeavyAlpineComponents(Alpine) {
    Alpine.data('studentWizard', (initial = {}) => {
        const emptyEducationRow = () => ({
            uid: newUid(),
            institute_name: '',
            degree: '',
            completion_status: '',
            year: '',
            grade_or_marks: '',
            roll_no: '',
            reg_no: '',
            keep_certificate_path: '',
            certificate_name: '',
        });

        const emptyFundRow = () => ({
            uid: newUid(),
            fee_fund_id: '',
            label: '',
            amount: '',
        });

        const emptyMobileRow = () => ({
            number: '',
        });

        const normalizeEducationRow = (row) => ({
            ...emptyEducationRow(),
            ...row,
            uid: row?.uid ?? newUid(),
        });

        const normalizeFundRow = (row) => ({
            ...emptyFundRow(),
            ...row,
            uid: row?.uid ?? newUid(),
            fee_fund_id: row?.fee_fund_id != null && String(row.fee_fund_id).trim() !== ''
                ? String(row.fee_fund_id)
                : '',
        });

        let educationRows = Array.isArray(initial.educationRows) ? initial.educationRows.map(normalizeEducationRow) : [];
        if (educationRows.length === 0) {
            educationRows = [emptyEducationRow()];
        }

        let studentMobileRows = Array.isArray(initial.studentMobileRows) ? initial.studentMobileRows.map((row) => ({
            number: String(row?.number ?? ''),
        })) : [];
        if (studentMobileRows.length === 0) {
            studentMobileRows = [emptyMobileRow()];
        }

        let parentMobileRows = Array.isArray(initial.parentMobileRows) ? initial.parentMobileRows.map((row) => ({
            number: String(row?.number ?? ''),
        })) : [];
        if (parentMobileRows.length === 0) {
            parentMobileRows = [emptyMobileRow()];
        }

        let fundRows = Array.isArray(initial.fundRows) ? initial.fundRows.map(normalizeFundRow) : [];
        if (fundRows.length === 0) {
            fundRows = [emptyFundRow()];
        }

        const feeFundOptions = Array.isArray(initial.feeFundOptions) ? initial.feeFundOptions : [];

        const initTuitionWatch = () => {
            if (initial.tuitionWatch != null && String(initial.tuitionWatch).trim() !== '') {
                return String(initial.tuitionWatch);
            }
            const fin = parseMoneyAmount(initial.finalWatch);
            const conc = parseMoneyAmount(initial.concessionWatch) ?? 0;
            if (fin !== null) {
                return formatMoneyAmount(fin + conc);
            }

            return '';
        };

        const instDefaults = Array.isArray(initial.installmentAmounts) ? initial.installmentAmounts : [];

        const initialStep = Number(initial.initialStep ?? 1);

        return {
        step: initialStep >= 1 && initialStep <= 4 ? initialStep : 1,
        total: 4,
        tuitionWatch: initTuitionWatch(),
        concessionWatch: String(initial.concessionWatch ?? ''),
        concessionPercentWatch: String(initial.concessionPercentWatch ?? ''),
        inst1: String(instDefaults[0] ?? ''),
        inst2: String(instDefaults[1] ?? ''),
        inst3: String(instDefaults[2] ?? ''),
        installmentsManual: Boolean(instDefaults[0] || instDefaults[1] || instDefaults[2]),
        photoPreviewUrl: initial.initialPhotoUrl ? String(initial.initialPhotoUrl) : '',
        educationRows,
        studentMobileRows,
        parentMobileRows,
        fundRows,
        feeFundOptions,
        checkRollUrl: String(initial.checkRollUrl ?? ''),
        enrollmentId: initial.enrollmentId != null && initial.enrollmentId !== '' ? String(initial.enrollmentId) : '',
        rollDuplicateError: '',
        rollCheckTimer: null,
        allowQuickAdmission: Boolean(initial.allowQuickAdmission),

        init() {
            this.syncConcessionPercentFromAmount();
            if (!this.installmentsManual) {
                this.applyDefaultInstallments();
            }
            this.$watch('step', (value) => {
                if (value === 4) {
                    this.$nextTick(() => this.syncSummary());
                }
            });
            this.$watch('concessionWatch', () => this.syncSummary());
            this.$watch('tuitionWatch', () => this.syncSummary());
            this.$nextTick(() => {
                this.scheduleRollDuplicateCheck();
                const cnicEl = this.$refs.wizardForm?.querySelector('[name="cnic"]');
                if (cnicEl) {
                    cnicEl.value = formatPakistanCnic(cnicEl.value);
                }
            });
        },

        batchLabel: '—',
        rollSummary: '—',
        admitDateSummary: '—',
        referencePersonSummary: '—',
        nameSummary: '—',
        fatherSummary: '—',
        genderSummary: '—',
        dobSummary: '—',
        cnicSummary: '—',
        emailSummary: '—',
        studentMobileSummary: '—',
        parentMobileSummary: '—',
        addressSummary: '—',
        referenceSummary: '—',
        concessionSummary: '—',
        finalSummary: '—',
        installmentSummary: '—',
        fundsPreviewSummary: '—',
        prevSchoolSummary: '—',
        prevDegreeSummary: '—',
        prevYearSummary: '—',
        prevGradeSummary: '—',

        bindPhotoPreview(event) {
            const file = event.target.files?.[0];
            if (!file) {
                this.photoPreviewUrl = '';
                return;
            }
            if (!file.type.startsWith('image/')) {
                this.photoPreviewUrl = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.photoPreviewUrl = String(e.target?.result ?? '');
            };
            reader.readAsDataURL(file);
        },

        clearPhoto() {
            this.photoPreviewUrl = '';
            const input = this.$refs.photoInput;
            if (input) {
                input.value = '';
            }
        },

        scheduleRollDuplicateCheck() {
            clearTimeout(this.rollCheckTimer);
            this.rollCheckTimer = setTimeout(() => this.runRollDuplicateCheck(), 400);
        },

        async runRollDuplicateCheck() {
            if (!this.checkRollUrl) {
                this.rollDuplicateError = '';
                return;
            }
            const form = this.$refs.wizardForm;
            if (!form) {
                return;
            }
            const batch = form.querySelector('[name="batch_id"]')?.value;
            const roll = form.querySelector('[name="roll_no"]')?.value ?? '';
            if (!batch || !String(roll).trim()) {
                this.rollDuplicateError = '';
                return;
            }
            try {
                const url = lmsRequestUrl(this.checkRollUrl);
                url.searchParams.set('batch_id', batch);
                url.searchParams.set('roll_no', roll);
                if (this.enrollmentId) {
                    url.searchParams.set('enrollment_id', this.enrollmentId);
                }
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!r.ok) {
                    this.rollDuplicateError = '';
                    return;
                }
                const j = await r.json();
                this.rollDuplicateError = j.duplicate ? (j.message || 'This roll number is already in use.') : '';
            } catch {
                this.rollDuplicateError = '';
            }
        },

        addEducationRow() {
            this.educationRows.push(emptyEducationRow());
        },

        removeEducationRow(index) {
            if (this.educationRows.length <= 1) {
                return;
            }
            this.educationRows.splice(index, 1);
        },

        formatCnicInput(event) {
            const el = event?.target;
            if (!el || el.name !== 'cnic') {
                return;
            }
            const formatted = formatPakistanCnic(el.value);
            if (formatted !== el.value) {
                el.value = formatted;
            }
        },

        onEducationCertificateChange(index, event) {
            const file = event.target.files?.[0];
            const row = this.educationRows[index];
            if (!row) {
                return;
            }
            if (!file) {
                return;
            }
            row.certificate_name = file.name;
            row.keep_certificate_path = '';
        },

        addStudentMobileRow() {
            this.studentMobileRows.push(emptyMobileRow());
        },

        removeStudentMobileRow(index) {
            if (this.studentMobileRows.length <= 1) {
                this.studentMobileRows[0].number = '';
                return;
            }
            this.studentMobileRows.splice(index, 1);
        },

        addParentMobileRow() {
            this.parentMobileRows.push(emptyMobileRow());
        },

        removeParentMobileRow(index) {
            if (this.parentMobileRows.length <= 1) {
                this.parentMobileRows[0].number = '';
                return;
            }
            this.parentMobileRows.splice(index, 1);
        },

        mobileRowsSummary(rows) {
            return rows.map((row) => String(row.number ?? '').trim()).filter(Boolean).join(', ') || '—';
        },

        addFundRow() {
            this.fundRows.push(emptyFundRow());
        },

        removeFundRow(index) {
            if (this.fundRows.length <= 1) {
                return;
            }
            this.fundRows.splice(index, 1);
        },

        listedTuitionHidden() {
            const gross = parseMoneyAmount(this.tuitionWatch);

            return gross !== null ? formatMoneyAmount(gross) : '';
        },

        grossAmount() {
            return parseMoneyAmount(this.tuitionWatch) ?? 0;
        },

        concessionAmount() {
            return parseMoneyAmount(this.concessionWatch) ?? 0;
        },

        payableAmount() {
            return Math.max(0, Math.round((this.grossAmount() - this.concessionAmount()) * 100) / 100);
        },

        syncConcessionPercentFromAmount() {
            const gross = this.grossAmount();
            const conc = this.concessionAmount();
            if (gross > 0 && conc >= 0) {
                this.concessionPercentWatch = formatMoneyAmount((conc / gross) * 100);
            } else {
                this.concessionPercentWatch = '';
            }
        },

        onConcessionAmountInput() {
            this.syncConcessionPercentFromAmount();
            this.onTuitionOrConcessionChange();
        },

        onConcessionPercentInput() {
            const gross = this.grossAmount();
            const pct = parseMoneyAmount(this.concessionPercentWatch);
            if (gross > 0 && pct !== null) {
                this.concessionWatch = formatMoneyAmount((gross * pct) / 100);
            }
            this.onTuitionOrConcessionChange();
        },

        onTuitionOrConcessionChange() {
            if (!this.installmentsManual) {
                this.applyDefaultInstallments();
            }
        },

        applyDefaultInstallments() {
            const payable = this.payableAmount();
            if (payable <= 0) {
                this.inst1 = '';
                this.inst2 = '';
                this.inst3 = '';

                return;
            }
            const cents = Math.round(payable * 100);
            const parts = splitSemesterTuitionThreeWayCents(cents);
            if (!parts) {
                this.inst1 = '';
                this.inst2 = '';
                this.inst3 = '';

                return;
            }
            this.inst1 = formatMoneyAmount(parts[0] / 100);
            this.inst2 = formatMoneyAmount(parts[1] / 100);
            this.inst3 = formatMoneyAmount(parts[2] / 100);
        },

        onInstallmentInput() {
            this.installmentsManual = true;
        },

        resetInstallmentsToAuto() {
            this.installmentsManual = false;
            this.applyDefaultInstallments();
        },

        installmentAmounts() {
            return [
                parseMoneyAmount(this.inst1),
                parseMoneyAmount(this.inst2),
                parseMoneyAmount(this.inst3),
            ];
        },

        installmentSum() {
            return this.installmentAmounts().reduce((sum, n) => sum + (n ?? 0), 0);
        },

        installmentBalanced() {
            const payable = this.payableAmount();
            if (payable <= 0) {
                return true;
            }
            const amounts = this.installmentAmounts();
            if (amounts.some((n) => n === null)) {
                return false;
            }

            return Math.abs(this.installmentSum() - payable) < 0.02;
        },

        installmentSumStatus() {
            const payable = this.payableAmount();
            if (payable <= 0) {
                return '';
            }
            const amounts = this.installmentAmounts();
            if (amounts.some((n) => n === null)) {
                return 'Enter all three installment amounts.';
            }
            const sum = this.installmentSum();
            const diff = Math.round((payable - sum) * 100) / 100;
            if (Math.abs(diff) < 0.02) {
                return `Installments total ${formatMoneyAmount(sum)} — matches fee after concession.`;
            }

            return `Installments total ${formatMoneyAmount(sum)} — must equal ${formatMoneyAmount(payable)} after concession (difference ${formatMoneyAmount(Math.abs(diff))}).`;
        },

        validateFeeStep() {
            const gross = parseMoneyAmount(this.tuitionWatch);
            if (gross === null || gross < 0) {
                // eslint-disable-next-line no-alert
                alert('Enter a valid semester fee.');

                return false;
            }
            const conc = parseMoneyAmount(this.concessionWatch);
            if (this.concessionWatch.trim() !== '' && (conc === null || conc < 0)) {
                // eslint-disable-next-line no-alert
                alert('Enter a valid concession amount or percentage.');

                return false;
            }
            if (conc !== null && conc > gross) {
                // eslint-disable-next-line no-alert
                alert('Concession cannot be greater than the semester fee.');

                return false;
            }
            const payable = this.payableAmount();
            if (payable > 0 && !this.installmentBalanced()) {
                // eslint-disable-next-line no-alert
                alert('The three installments must add up exactly to the fee after concession.');

                return false;
            }

            return true;
        },

        validateFundStep() {
            for (const row of this.fundRows) {
                const amountRaw = String(row.amount ?? '').trim();
                const fundId = String(row.fee_fund_id ?? '').trim();
                if (amountRaw === '' && fundId === '') {
                    continue;
                }
                if (fundId === '' && amountRaw !== '') {
                    // eslint-disable-next-line no-alert
                    alert('Select a fund for each amount entered.');

                    return false;
                }
                if (amountRaw !== '' && parseMoneyAmount(amountRaw) === null) {
                    // eslint-disable-next-line no-alert
                    alert('Enter a valid amount for each semester fund.');

                    return false;
                }
            }

            return true;
        },

        installmentList() {
            const labels = ['Semester installment 1', 'Semester installment 2', 'Semester installment 3'];
            const amounts = [this.inst1, this.inst2, this.inst3];

            return amounts
                .map((amount, i) => ({
                    label: labels[i],
                    due: 'Calendar TBD',
                    amount: String(amount ?? ''),
                }))
                .filter((row) => String(row.amount).trim() !== '');
        },

        next() {
            if (!this.validatePanel(this.step)) {
                return;
            }
            if (this.step === 3) {
                this.syncSummary();
            }
            if (this.step < this.total) {
                this.step += 1;
            }
        },

        prev() {
            if (this.step > 1) {
                this.step -= 1;
            }
        },

        goTo(n) {
            if (n < 1 || n > this.total || n === this.step) {
                return;
            }
            if (n > this.step) {
                for (let i = this.step; i < n; i += 1) {
                    if (!this.validatePanel(i)) {
                        return;
                    }
                }
            }
            if (n === 4) {
                this.syncSummary();
            }
            this.step = n;
        },

        validateEnrollmentSidebar() {
            const form = this.$refs.wizardForm;
            if (!form) {
                return true;
            }
            for (const name of ['batch_id', 'enrolled_on']) {
                const el = form.querySelector(`[name="${name}"]`);
                if (el && !el.checkValidity()) {
                    el.reportValidity();
                    el.focus({ preventScroll: false });
                    return false;
                }
            }
            if (this.rollDuplicateError) {
                const roll = form.querySelector('[name="roll_no"]');
                if (roll) {
                    roll.focus({ preventScroll: false });
                }
                return false;
            }
            return true;
        },

        validatePanel(panelIndex) {
            if (panelIndex === 1 && !this.validateEnrollmentSidebar()) {
                return false;
            }
            if (panelIndex === 2 && !this.validateFeeStep()) {
                return false;
            }
            if (panelIndex === 3) {
                return this.validateFundStep();
            }
            const root = this.$root;
            const panel = root.querySelector(`[data-wizard-step="${panelIndex}"]`);
            if (!panel) {
                return true;
            }
            const fields = panel.querySelectorAll('input, select, textarea');
            for (const el of fields) {
                if (el.type === 'hidden' || el.type === 'file') {
                    continue;
                }
                if (!el.checkValidity()) {
                    el.reportValidity();
                    el.focus({ preventScroll: false });
                    return false;
                }
            }
            return true;
        },

        syncSummary() {
            const form = this.$refs.wizardForm;
            if (!form) {
                return;
            }
            const batchSelect = form.querySelector('[name="batch_id"]');
            this.batchLabel = batchSelect?.options[batchSelect.selectedIndex]?.text?.trim() || '—';
            this.rollSummary = plcRollSummary(form.querySelector('[name="roll_no"]')?.value);
            this.admitDateSummary = form.querySelector('[name="enrolled_on"]')?.value || '—';
            this.referencePersonSummary = form.querySelector('[name="admission_no"]')?.value?.trim() || '—';
            this.nameSummary = form.querySelector('[name="full_name"]')?.value?.trim() || '—';
            this.fatherSummary = form.querySelector('[name="father_name"]')?.value?.trim() || '—';
            const genderSelect = form.querySelector('[name="gender"]');
            this.genderSummary = genderSelect?.options[genderSelect.selectedIndex]?.text?.trim() || '—';
            this.dobSummary = form.querySelector('[name="date_of_birth"]')?.value || '—';
            const cnicRaw = form.querySelector('[name="cnic"]')?.value?.trim() || '';
            this.cnicSummary = cnicRaw !== '' ? formatPakistanCnic(cnicRaw) : '—';
            this.emailSummary = form.querySelector('[name="email"]')?.value?.trim() || '—';
            this.studentMobileSummary = this.mobileRowsSummary(this.studentMobileRows);
            this.parentMobileSummary = this.mobileRowsSummary(this.parentMobileRows);
            this.addressSummary = form.querySelector('[name="address"]')?.value?.trim() || '—';
            this.referenceSummary = form.querySelector('[name="reference_note"]')?.value?.trim() || '—';

            const concession = parseMoneyAmount(form.querySelector('[name="concession_preview"]')?.value);
            const finalFee = this.payableAmount();
            const instRows = this.installmentList();
            if (finalFee >= 0) {
                const concAmt = concession ?? 0;
                const gross = parseMoneyAmount(form.querySelector('[name="tuition_preview"]')?.value) ?? finalFee + concAmt;
                const pct = gross > 0 && concAmt > 0 ? Math.round((concAmt / gross) * 10000) / 100 : null;
                this.concessionSummary = concAmt > 0
                    ? (pct !== null ? `${formatMoneyAmount(concAmt)} (${pct}%)` : formatMoneyAmount(concAmt))
                    : '0';
                this.finalSummary = formatMoneyAmount(finalFee);
            } else {
                this.concessionSummary = '—';
                this.finalSummary = '—';
            }
            if (instRows.length === 3) {
                this.installmentSummary = instRows.map((r) => r.amount).join(' + ');
            } else {
                this.installmentSummary = '—';
            }

            const fundParts = this.fundRows
                .map((r) => {
                    const fid = String(r.fee_fund_id ?? '').trim();
                    let name = (r.label ?? '').trim();
                    if (fid) {
                        const o = this.feeFundOptions.find((x) => String(x.id) === fid);
                        if (o && String(o.name).trim() !== '') {
                            name = String(o.name).trim();
                        }
                    }
                    const amt = String(r.amount ?? '').trim();
                    if (!fid && !name && !amt) {
                        return null;
                    }
                    const display = name || 'Semester fund';
                    return amt ? `${display}: ${amt}` : display;
                })
                .filter(Boolean);
            this.fundsPreviewSummary = fundParts.length ? fundParts.join(' · ') : '—';

            const schools = this.educationRows.map((r) => (r.institute_name ?? '').trim()).filter(Boolean);
            this.prevSchoolSummary = schools.length ? schools.join('; ') : '—';
            const firstEdu = this.educationRows.find((r) => (r.institute_name ?? '').trim() !== '');
            this.prevDegreeSummary = firstEdu ? (firstEdu.degree ?? '').trim() || '—' : '—';
            this.prevYearSummary = firstEdu ? String(firstEdu.year ?? '').trim() || '—' : '—';
            this.prevGradeSummary = firstEdu ? (firstEdu.grade_or_marks ?? '').trim() || '—' : '—';
        },

        submitForm() {
            if (!this.validateEnrollmentSidebar()) {
                this.step = 1;
                return;
            }
            if (!this.validateFeeStep()) {
                this.step = 2;
                return;
            }
            for (let i = 1; i <= this.total; i += 1) {
                if (!this.validatePanel(i)) {
                    this.step = i;
                    return;
                }
            }
            const photo = this.$refs.photoInput;
            if (photo && photo.files?.length && !photo.checkValidity()) {
                photo.reportValidity();
                this.step = 1;
                return;
            }
            if (this.$refs.quickAdmissionInput) {
                this.$refs.quickAdmissionInput.value = '';
            }
            if (this.$refs.saveStepInput) {
                this.$refs.saveStepInput.value = '';
            }
            this.syncSummary();
            this.$refs.wizardForm.requestSubmit();
        },

        saveCurrentStep() {
            const form = this.$refs.wizardForm;
            if (!form) {
                return;
            }
            if (!this.validatePanel(this.step)) {
                return;
            }
            if (this.step === 1) {
                const photo = this.$refs.photoInput;
                if (photo && photo.files?.length && !photo.checkValidity()) {
                    photo.reportValidity();
                    return;
                }
            }
            if (this.$refs.quickAdmissionInput) {
                this.$refs.quickAdmissionInput.value = '';
            }
            if (this.$refs.saveStepInput) {
                this.$refs.saveStepInput.value = String(this.step);
            }
            form.submit();
        },

        submitQuickAdmission() {
            const form = this.$refs.wizardForm;
            if (!form) {
                return;
            }
            for (const name of ['batch_id', 'full_name', 'father_name', 'roll_no']) {
                const el = form.querySelector(`[name="${name}"]`);
                if (!el || !String(el.value ?? '').trim()) {
                    if (el) {
                        el.reportValidity();
                        el.focus({ preventScroll: false });
                    }
                    this.step = 1;
                    return;
                }
            }
            if (this.rollDuplicateError) {
                const roll = form.querySelector('[name="roll_no"]');
                if (roll) {
                    roll.focus({ preventScroll: false });
                }
                this.step = 1;
                return;
            }
            if (this.$refs.quickAdmissionInput) {
                this.$refs.quickAdmissionInput.value = '1';
            }
            form.submit();
        },
    };
    });

    /**
     * Year → semester → section pickers for GET filter forms (balance sheet, etc.).
     */
    Alpine.data('lmsSemesterPlacementPickers', (initial = {}) => ({
        allBatches: Array.isArray(initial.allBatches) ? initial.allBatches : [],
        academicYearId: String(initial.academicYearId ?? ''),
        semesterKey: String(initial.semesterKey ?? ''),
        batchId: String(initial.batchId ?? ''),
        get semesterOptions() {
            const y = this.academicYearId;
            if (!y) {
                return [];
            }
            const seen = new Set();
            const out = [];
            for (const b of this.allBatches) {
                if (String(b.year_id) !== String(y)) {
                    continue;
                }
                const key = String(b.semester_key ?? '');
                if (seen.has(key)) {
                    continue;
                }
                seen.add(key);
                out.push({
                    key,
                    label: b.semester_label ?? key,
                    level_sort: b.level_sort ?? 0,
                });
            }
            out.sort((a, b) => (a.level_sort - b.level_sort) || String(a.label).localeCompare(String(b.label)));

            return out;
        },
        get sectionBatches() {
            const y = this.academicYearId;
            const sk = this.semesterKey;
            if (!y || !sk) {
                return [];
            }

            return this.allBatches.filter(
                (b) => String(b.year_id) === String(y) && String(b.semester_key ?? '') === String(sk),
            );
        },
        onYearChange() {
            this.semesterKey = '';
            this.batchId = '';
        },
        onSemesterChange() {
            this.batchId = '';
        },
    }));

    Alpine.data('feeUpdateForm', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        updatePrefillUrl: String(initial.updatePrefillUrl ?? ''),
        allBatches: Array.isArray(initial.allBatches) ? initial.allBatches : [],
        batchId: String(initial.batchId ?? ''),
        academicYearId: String(initial.academicYearId ?? ''),
        studentId: String(initial.studentId ?? ''),
        selectedLabel: initial.selectedLabel ?? '',
        q: String(initial.initialSearchQ ?? ''),
        students: [],
        loading: false,
        debounce: null,
        fetchAbort: null,
        tuitionLoading: false,
        tuitionSummary: { found: false },
        discountMode: String(initial.discountMode ?? 'amount'),
        discountValue: String(initial.discountValue ?? ''),
        previewAmount: 0,
        previewPercent: 0,
        init() {
            if (this.q.trim() !== '') {
                this.fetchStudents().then(() => {
                    this.syncSelectedLabel();
                    if (this.studentId && this.batchId) {
                        this.loadTuitionSummary();
                    }
                });
            }
            this.$watch('q', () => this.queueSearch());
            this.sanitizeDiscountValue();
            this.updatePreview();
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                this.students = [];
                this.loading = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                this.students = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                url.searchParams.set('q', qq);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        syncSelectedLabel() {
            if (!this.studentId) {
                return;
            }
            const row = this.students.find(
                (s) => String(s.student_id) === String(this.studentId) && String(s.batch_id) === String(this.batchId),
            );
            if (row) {
                this.selectedLabel = this.rowLabel(row);
            }
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const roll = row.roll_display && row.roll_display !== '—' ? `${row.roll_display} — ` : '';

            return roll + (row.full_name ?? '');
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.batchId = String(row.batch_id);
            const batch = this.allBatches.find((b) => String(b.id) === String(row.batch_id));
            this.academicYearId = batch ? String(batch.year_id) : '';
            this.selectedLabel = this.rowLabel(row);
            this.loadTuitionSummary();
        },
        resetTuitionSummary() {
            this.tuitionSummary = { found: false };
        },
        async loadTuitionSummary() {
            if (!this.updatePrefillUrl || !this.batchId || !this.studentId) {
                this.resetTuitionSummary();

                return;
            }
            this.tuitionLoading = true;
            try {
                const url = lmsRequestUrl(this.updatePrefillUrl);
                url.searchParams.set('batch_id', this.batchId);
                url.searchParams.set('student_id', this.studentId);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!r.ok) {
                    this.resetTuitionSummary();

                    return;
                }
                const data = await r.json();
                this.tuitionSummary = data && data.found === true ? data : { found: false };
                this.updatePreview();
            } catch {
                this.resetTuitionSummary();
            } finally {
                this.tuitionLoading = false;
            }
        },
        updatePreview() {
            const val = Number(this.discountValue || 0);
            const totalTuition = Number(this.tuitionSummary?.total_tuition ?? 0);
            const remaining = Number(this.tuitionSummary?.remaining_tuition ?? 0);
            if (!Number.isFinite(val) || val < 0) {
                this.previewAmount = 0;
                this.previewPercent = 0;

                return;
            }
            if (this.discountMode === 'percentage') {
                this.previewPercent = val;
                const amountFromTotal = totalTuition > 0 ? (totalTuition * val) / 100 : 0;
                this.previewAmount = remaining > 0 ? Math.min(remaining, amountFromTotal) : 0;
            } else {
                this.previewAmount = remaining > 0 ? Math.min(val, remaining) : 0;
                this.previewPercent = totalTuition > 0 ? (Math.min(val, remaining) / totalTuition) * 100 : 0;
            }
        },
        onDiscountModeChange() {
            this.sanitizeDiscountValue();
            this.updatePreview();
        },
        sanitizeDiscountValue() {
            let raw = String(this.discountValue ?? '');
            if (this.discountMode === 'percentage') {
                raw = raw.replace(/[^0-9.]/g, '');
                const dot = raw.indexOf('.');
                if (dot !== -1) {
                    raw = raw.slice(0, dot + 1) + raw.slice(dot + 1).replace(/\./g, '');
                }
                const parts = raw.split('.');
                if (parts.length === 2 && parts[1].length > 2) {
                    raw = `${parts[0]}.${parts[1].slice(0, 2)}`;
                }
            } else {
                raw = raw.replace(/\D/g, '');
            }
            this.discountValue = raw;
        },
        onDiscountValueInput() {
            this.sanitizeDiscountValue();
            this.updatePreview();
        },
        validateSubmit(evt) {
            if (!this.studentId || !this.batchId || !this.academicYearId) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select a student from the list.');

                return false;
            }

            return true;
        },
    }));

    Alpine.data('feeReviseDiscountForm', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        revisePrefillUrl: String(initial.revisePrefillUrl ?? ''),
        studentId: String(initial.studentId ?? ''),
        selectedLabel: initial.selectedLabel ?? '',
        q: String(initial.initialSearchQ ?? ''),
        students: [],
        semesters: [],
        selectedBatchIds: Array.isArray(initial.batchIds) ? initial.batchIds.map((id) => String(id)).filter(Boolean) : [],
        loading: false,
        debounce: null,
        fetchAbort: null,
        tuitionLoading: false,
        discountMode: String(initial.discountMode ?? 'percentage'),
        discountValue: String(initial.discountValue ?? ''),
        previewAmount: 0,
        previewPercent: 0,
        previewFinal: 0,
        previewDelta: 0,
        totalGross: 0,
        totalCurrentDiscount: 0,
        totalCurrentFinal: 0,
        totalPaid: 0,
        init() {
            if (this.q.trim() !== '') {
                this.fetchStudents().then(() => {
                    this.syncSelectedLabel();
                    if (this.studentId) {
                        this.loadSemesters();
                    }
                });
            }
            this.$watch('q', () => this.queueSearch());
            this.sanitizeDiscountValue();
            this.recomputeTotals();
            this.updatePreview();
        },
        get selectedSemesters() {
            if (!Array.isArray(this.semesters) || this.semesters.length === 0) {
                return [];
            }

            return this.semesters.filter((sem) => this.selectedBatchIds.includes(String(sem.batch_id)));
        },
        get allSemestersSelected() {
            return this.semesters.length > 0 && this.selectedBatchIds.length === this.semesters.length;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                this.students = [];
                this.loading = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                this.students = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                url.searchParams.set('q', qq);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        syncSelectedLabel() {
            if (!this.studentId) {
                return;
            }
            const row = this.students.find((s) => String(s.student_id) === String(this.studentId));
            if (row) {
                this.selectedLabel = this.rowLabel(row);
            }
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const roll = row.roll_display && row.roll_display !== '—' ? `${row.roll_display} — ` : '';

            return roll + (row.full_name ?? '');
        },
        formatMoney(amount) {
            const n = Number(amount || 0);
            if (!Number.isFinite(n)) {
                return '0';
            }

            return n.toLocaleString(undefined, { maximumFractionDigits: 0 });
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.selectedLabel = this.rowLabel(row);
            this.semesters = [];
            this.selectedBatchIds = [];
            this.recomputeTotals();
            this.updatePreview();
            this.loadSemesters();
        },
        isSemesterSelected(batchId) {
            return this.selectedBatchIds.includes(String(batchId));
        },
        toggleSemester(batchId) {
            const id = String(batchId);
            if (this.selectedBatchIds.includes(id)) {
                this.selectedBatchIds = this.selectedBatchIds.filter((v) => v !== id);
            } else {
                this.selectedBatchIds = [...this.selectedBatchIds, id];
            }
            this.recomputeTotals();
            this.updatePreview();
        },
        toggleAllSemesters() {
            if (this.allSemestersSelected) {
                this.selectedBatchIds = [];
            } else {
                this.selectedBatchIds = this.semesters.map((s) => String(s.batch_id));
            }
            this.recomputeTotals();
            this.updatePreview();
        },
        recomputeTotals() {
            const selected = this.selectedSemesters;
            this.totalGross = selected.reduce((sum, sem) => sum + Number(sem.gross ?? 0), 0);
            this.totalCurrentDiscount = selected.reduce((sum, sem) => sum + Number(sem.discount ?? 0), 0);
            this.totalCurrentFinal = selected.reduce((sum, sem) => sum + Number(sem.final ?? 0), 0);
            this.totalPaid = selected.reduce((sum, sem) => sum + Number(sem.paid_total ?? 0), 0);
        },
        async loadSemesters() {
            if (!this.revisePrefillUrl || !this.studentId) {
                this.semesters = [];
                this.selectedBatchIds = [];
                this.recomputeTotals();
                this.updatePreview();

                return;
            }
            this.tuitionLoading = true;
            try {
                const url = lmsRequestUrl(this.revisePrefillUrl);
                url.searchParams.set('student_id', this.studentId);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!r.ok) {
                    this.semesters = [];
                    this.selectedBatchIds = [];
                    this.recomputeTotals();
                    this.updatePreview();

                    return;
                }
                const data = await r.json();
                this.semesters = data && Array.isArray(data.semesters) ? data.semesters : [];
                if (this.selectedBatchIds.length === 0 && this.semesters.length > 0) {
                    this.selectedBatchIds = this.semesters.map((s) => String(s.batch_id));
                } else {
                    this.selectedBatchIds = this.selectedBatchIds.filter((id) => this.semesters.some((s) => String(s.batch_id) === String(id)));
                }
                this.recomputeTotals();
                this.updatePreview();
            } catch {
                this.semesters = [];
                this.selectedBatchIds = [];
                this.recomputeTotals();
                this.updatePreview();
            } finally {
                this.tuitionLoading = false;
            }
        },
        updatePreview() {
            const val = Number(this.discountValue || 0);
            const gross = Number(this.totalGross || 0);
            const currentFinal = Number(this.totalCurrentFinal || 0);
            if (!Number.isFinite(val) || val < 0 || gross <= 0) {
                this.previewAmount = 0;
                this.previewPercent = 0;
                this.previewFinal = 0;
                this.previewDelta = 0;

                return;
            }
            if (this.discountMode === 'percentage') {
                this.previewPercent = val;
                this.previewAmount = Math.min(gross, (gross * val) / 100);
            } else {
                this.previewAmount = Math.min(val * this.selectedSemesters.length, gross);
                this.previewPercent = gross > 0 ? (this.previewAmount / gross) * 100 : 0;
            }
            this.previewFinal = Math.max(0, gross - this.previewAmount);
            this.previewDelta = this.previewFinal - currentFinal;
        },
        onDiscountModeChange() {
            this.sanitizeDiscountValue();
            this.updatePreview();
        },
        sanitizeDiscountValue() {
            let raw = String(this.discountValue ?? '');
            if (this.discountMode === 'percentage') {
                raw = raw.replace(/[^0-9.]/g, '');
                const dot = raw.indexOf('.');
                if (dot !== -1) {
                    raw = raw.slice(0, dot + 1) + raw.slice(dot + 1).replace(/\./g, '');
                }
                const parts = raw.split('.');
                if (parts.length === 2 && parts[1].length > 2) {
                    raw = `${parts[0]}.${parts[1].slice(0, 2)}`;
                }
                const pct = Number(raw);
                if (Number.isFinite(pct) && pct > 100) {
                    raw = '100';
                }
            } else {
                raw = raw.replace(/\D/g, '');
            }
            this.discountValue = raw;
        },
        onDiscountValueInput() {
            this.sanitizeDiscountValue();
            this.updatePreview();
        },
        validateSubmit(evt) {
            if (!this.studentId || this.selectedBatchIds.length === 0) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select a student and at least one semester.');

                return false;
            }

            return true;
        },
    }));

    /**
     * Semester (batch) + searchable class list. Do not use <template x-for> inside <select> — it is invalid HTML and options never appear in many browsers.
     */
    Alpine.data('feeGenerateForm', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        generatePrefillUrl: String(initial.generatePrefillUrl ?? ''),
        allBatches: Array.isArray(initial.allBatches) ? initial.allBatches : [],
        academicYearId: String(initial.academicYearId ?? ''),
        semesterKey: String(initial.semesterKey ?? ''),
        filterBatchId: String(initial.filterBatchId ?? ''),
        batchId: String(initial.batchId ?? ''),
        students: [],
        studentId: String(initial.studentId ?? ''),
        selectedLabel: initial.selectedLabel ?? '',
        isEditMode: Boolean(initial.isEditMode),
        q: '',
        loading: false,
        debounce: null,
        fetchAbort: null,
        tuition: String(initial.tuition ?? ''),
        discount: String(initial.discount ?? '0'),
        asInstallments: initial.asInstallments !== false,
        inst1: String(initial.inst1 ?? ''),
        inst2: String(initial.inst2 ?? ''),
        inst3: String(initial.inst3 ?? ''),
        init() {
            if (this.studentId && this.batchId) {
                this.fetchStudents().then(() => {
                    this.syncSelectedLabelFromList();
                    this.loadStudentPrefill();
                });
            } else if (this.filterBatchId) {
                this.fetchStudents();
            }
            if (this.asInstallments && !this.inst1 && !this.inst2 && !this.inst3) {
                this.applyDefaultInstallments();
            }
            this.$watch('q', () => this.queueSearch());
        },
        get semesterOptions() {
            const y = this.academicYearId;
            if (!y) {
                return [];
            }
            const seen = new Set();
            const out = [];
            for (const b of this.allBatches) {
                if (String(b.year_id) !== String(y)) {
                    continue;
                }
                const key = String(b.semester_key ?? '');
                if (seen.has(key)) {
                    continue;
                }
                seen.add(key);
                out.push({
                    key,
                    label: b.semester_label ?? key,
                    level_sort: b.level_sort ?? 0,
                });
            }
            out.sort((a, b) => (a.level_sort - b.level_sort) || String(a.label).localeCompare(String(b.label)));

            return out;
        },
        get sectionBatches() {
            const y = this.academicYearId;
            const sk = this.semesterKey;
            if (!y || !sk) {
                return [];
            }

            return this.allBatches.filter((b) => String(b.year_id) === String(y) && String(b.semester_key ?? '') === String(sk));
        },
        onYearChange() {
            this.semesterKey = '';
            this.filterBatchId = '';
            this.batchId = '';
            this.studentId = '';
            this.selectedLabel = '';
            this.isEditMode = false;
            this.q = '';
            this.students = [];
        },
        onSemesterChange() {
            this.filterBatchId = '';
            this.batchId = '';
            this.studentId = '';
            this.selectedLabel = '';
            this.isEditMode = false;
            this.q = '';
            this.students = [];
        },
        onFilterBatchChange() {
            this.studentId = '';
            this.selectedLabel = '';
            this.isEditMode = false;
            this.batchId = '';
            this.fetchStudents();
        },
        async fetchStudents() {
            this.students = [];
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (!this.filterBatchId && qq === '') {
                return;
            }
            if (qq !== '' && qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                if (this.filterBatchId) {
                    url.searchParams.set('batch_id', this.filterBatchId);
                }
                if (this.academicYearId) {
                    url.searchParams.set('academic_year_id', this.academicYearId);
                }
                if (this.semesterKey) {
                    url.searchParams.set('semester_key', this.semesterKey);
                }
                url.searchParams.set('include_transferred', '1');
                if (qq) {
                    url.searchParams.set('q', qq);
                }
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        syncSelectedLabelFromList() {
            if (!this.studentId) {
                return;
            }
            const row = this.students.find(
                (s) => String(s.student_id) === String(this.studentId) && String(s.batch_id) === String(this.batchId),
            );
            if (row) {
                this.selectedLabel = this.rowLabel(row);
                this.isEditMode = Boolean(row.has_semester_tuition);
            }
        },
        queueSearch() {
            clearTimeout(this.debounce);
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const roll = row.roll_display && row.roll_display !== '—' ? `${row.roll_display} — ` : '';
            const section = row.batch_label ? ` (${row.batch_label})` : '';
            const transferred = String(row.enrollment_status ?? '') === 'transferred' ? ' · transferred' : '';

            return roll + (row.full_name ?? '') + section + transferred;
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.batchId = String(row.batch_id);
            this.isEditMode = Boolean(row.has_semester_tuition);
            this.selectedLabel = this.rowLabel(row);
            if (this.isEditMode) {
                this.asInstallments = true;
            }
            this.loadStudentPrefill();
        },
        async loadStudentPrefill() {
            if (!this.generatePrefillUrl || !this.batchId || !this.studentId) {
                return;
            }
            const resetToDefaults = () => {
                this.tuition = '';
                this.discount = '0';
                this.asInstallments = true;
                this.inst1 = '';
                this.inst2 = '';
                this.inst3 = '';
            };
            try {
                const url = lmsRequestUrl(this.generatePrefillUrl);
                url.searchParams.set('batch_id', this.batchId);
                url.searchParams.set('student_id', this.studentId);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!r.ok) {
                    if (!this.isEditMode) {
                        resetToDefaults();
                    }

                    return;
                }
                const data = await r.json();
                if (!data || data.found !== true) {
                    if (!this.isEditMode) {
                        resetToDefaults();
                    }

                    return;
                }
                this.isEditMode = true;
                this.asInstallments = true;
                this.tuition = String(data.tuition_total ?? '');
                this.discount = String(data.discount_amount ?? '0');
                this.inst1 = String(data.installment_1 ?? '');
                this.inst2 = String(data.installment_2 ?? '');
                this.inst3 = String(data.installment_3 ?? '');
            } catch {
                if (!this.isEditMode) {
                    resetToDefaults();
                }
            }
        },
        parseCents(raw) {
            return parseMoneyToCents(raw);
        },
        get grossCents() {
            return this.parseCents(this.tuition);
        },
        get discountCents() {
            return this.parseCents(this.discount) ?? 0;
        },
        get finalCents() {
            const g = this.grossCents;
            if (g === null) {
                return null;
            }

            return Math.max(0, g - this.discountCents);
        },
        finalDisplay() {
            const c = this.finalCents;
            if (c === null || c < 0) {
                return '—';
            }

            return this.centsToStr(c);
        },
        splitThree(cents) {
            const parts = splitSemesterTuitionThreeWayCents(cents);
            if (!parts) {
                return [0, 0, 0];
            }

            return parts;
        },
        centsToStr(c) {
            return centsToWholeRupeesStr(c);
        },
        applyDefaultInstallments() {
            const c = this.finalCents;
            if (c === null || c <= 0) {
                this.inst1 = '';
                this.inst2 = '';
                this.inst3 = '';

                return;
            }
            const parts = this.splitThree(c);
            this.inst1 = this.centsToStr(parts[0]);
            this.inst2 = this.centsToStr(parts[1]);
            this.inst3 = this.centsToStr(parts[2]);
        },
        onTuitionOrDiscountInput() {
            if (this.asInstallments) {
                this.applyDefaultInstallments();
            }
        },
        onInstallmentInput() {
            /* user-edited; no auto rebalance */
        },
        onToggleInstallments() {
            if (this.asInstallments) {
                this.applyDefaultInstallments();
            }
        },
        get sumInstCents() {
            return (
                (this.parseCents(this.inst1) ?? 0) +
                (this.parseCents(this.inst2) ?? 0) +
                (this.parseCents(this.inst3) ?? 0)
            );
        },
        /** Explicit 0 on all three fields clears posted semester installments (final fee may stay > 0). */
        get explicitTripleZeroInstallments() {
            if (!this.asInstallments) {
                return false;
            }
            const f = this.finalCents;
            if (f === null || f <= 0) {
                return false;
            }

            return (
                this.parseCents(this.inst1) === 0 &&
                this.parseCents(this.inst2) === 0 &&
                this.parseCents(this.inst3) === 0
            );
        },
        get instSumMismatch() {
            if (!this.asInstallments) {
                return 0;
            }
            const f = this.finalCents;
            if (f === null || f <= 0) {
                return 0;
            }
            if (this.explicitTripleZeroInstallments) {
                return 0;
            }

            return f - this.sumInstCents;
        },
        installmentSumHint() {
            if (!this.asInstallments || this.finalCents === null || this.finalCents <= 0) {
                return '';
            }
            if (this.explicitTripleZeroInstallments) {
                return 'All three installments are 0 — saving clears semester tuition charges (no new receivable), while keeping total fee and discount as entered.';
            }
            const sum = this.sumInstCents;
            const diff = this.instSumMismatch;

            return `${this.centsToStr(sum)} (final ${this.centsToStr(this.finalCents)}${diff === 0 ? ', balanced' : ', diff ' + this.centsToStr(Math.abs(diff)) + (diff > 0 ? ' under' : ' over')})`;
        },
        validateSubmit(evt) {
            if (!this.batchId) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select a student from the list.');

                return false;
            }
            if (!this.studentId) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select a student from the list.');

                return false;
            }
            if (this.isEditMode && !this.asInstallments) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Students with existing semester tuition must be updated using three semester installments.');

                return false;
            }
            if (this.asInstallments) {
                const f = this.finalCents;
                if (f === null || f < 0) {
                    evt.preventDefault();
                    // eslint-disable-next-line no-alert
                    alert('Enter a valid total fee and discount (final fee may be zero for a full 100% waiver).');

                    return false;
                }
                if (f > 0 && this.instSumMismatch !== 0 && !this.explicitTripleZeroInstallments) {
                    evt.preventDefault();
                    // eslint-disable-next-line no-alert
                    alert('The three installments must add up exactly to the final fee after discount.');

                    return false;
                }
            }

            return true;
        },
    }));

    Alpine.data('announcementAudience', (initial = {}) => ({
        allBatches: Array.isArray(initial.allBatches) ? initial.allBatches : [],
        audienceAll: initial.audienceAll !== undefined ? Boolean(initial.audienceAll) : true,
        selectedIds: Array.isArray(initial.selectedIds) ? initial.selectedIds.map((x) => Number(x)).filter((n) => Number.isFinite(n)) : [],
        academicYearId: String(initial.academicYearId ?? ''),
        semesterKey: String(initial.semesterKey ?? ''),
        init() {
            this.selectedIds = (this.selectedIds || []).map((x) => Number(x)).filter((n) => Number.isFinite(n));
        },
        get yearOptions() {
            const seen = new Map();
            for (const b of this.allBatches) {
                const id = String(b.year_id ?? '');
                if (!id) {
                    continue;
                }
                if (seen.has(id)) {
                    continue;
                }
                const raw = (b.year_label && String(b.year_label).trim() !== '') ? String(b.year_label) : '';
                const label = raw || `Year ${id}`;
                seen.set(id, { id, label });
            }

            return [...seen.values()].sort((a, b) => String(a.label).localeCompare(String(b.label)));
        },
        get semesterOptions() {
            const y = this.academicYearId;
            if (!y) {
                return [];
            }
            const seen = new Set();
            const out = [];
            for (const b of this.allBatches) {
                if (String(b.year_id) !== String(y)) {
                    continue;
                }
                const key = String(b.semester_key ?? '');
                if (seen.has(key)) {
                    continue;
                }
                seen.add(key);
                out.push({
                    key,
                    label: b.semester_label ?? key,
                    level_sort: b.level_sort ?? 0,
                });
            }
            out.sort((a, b) => (a.level_sort - b.level_sort) || String(a.label).localeCompare(String(b.label)));

            return out;
        },
        get sectionBatches() {
            const y = this.academicYearId;
            const sk = this.semesterKey;
            if (!y || !sk) {
                return [];
            }

            return this.allBatches.filter(
                (b) => String(b.year_id) === String(y) && String(b.semester_key ?? '') === String(sk),
            );
        },
        onAudienceAllChange() {
            if (this.audienceAll) {
                this.selectedIds = [];
                this.academicYearId = '';
                this.semesterKey = '';
            }
        },
        onYearChange() {
            this.semesterKey = '';
            this.selectedIds = [];
        },
        onSemesterChange() {
            this.selectedIds = [];
        },
        toggleBatch(id) {
            const n = Number(id);
            if (!Number.isFinite(n)) {
                return;
            }
            const i = this.selectedIds.indexOf(n);
            if (i >= 0) {
                this.selectedIds.splice(i, 1);
            } else {
                this.selectedIds.push(n);
            }
        },
        isSelected(id) {
            return this.selectedIds.includes(Number(id));
        },
        validateSubmit(evt) {
            if (this.audienceAll) {
                return true;
            }
            if (!this.academicYearId || !this.semesterKey) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select academic year and semester, or choose entire institute.');

                return false;
            }
            if (this.selectedIds.length === 0) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select at least one section, or choose entire institute.');

                return false;
            }

            return true;
        },
    }));

    Alpine.data('feeGenerateBulkForm', (initial = {}) => ({
        bulkStudentsUrl: String(initial.bulkStudentsUrl ?? ''),
        allBatches: Array.isArray(initial.allBatches) ? initial.allBatches : [],
        academicYearId: String(initial.academicYearId ?? ''),
        semesterKey: String(initial.semesterKey ?? ''),
        batchId: String(initial.batchId ?? ''),
        includeTransferred: Boolean(initial.includeTransferred),
        rows: [],
        q: '',
        baseTuition: String(initial.tuition ?? ''),
        loading: false,
        enrollmentStatusLabel(row) {
            return String(row?.enrollment_status ?? '') === 'transferred' ? 'Transferred' : 'Active';
        },
        init() {
            if (this.batchId) {
                this.fetchRows();
            }
        },
        get filteredRows() {
            return filterRowsByStudentQuery(this.rows, this.q);
        },
        get semesterOptions() {
            const y = this.academicYearId;
            if (!y) {
                return [];
            }
            const seen = new Set();
            const out = [];
            for (const b of this.allBatches) {
                if (String(b.year_id) !== String(y)) {
                    continue;
                }
                const key = String(b.semester_key ?? '');
                if (seen.has(key)) {
                    continue;
                }
                seen.add(key);
                out.push({
                    key,
                    label: b.semester_label ?? key,
                    level_sort: b.level_sort ?? 0,
                });
            }
            out.sort((a, b) => (a.level_sort - b.level_sort) || String(a.label).localeCompare(String(b.label)));

            return out;
        },
        get sectionBatches() {
            const y = this.academicYearId;
            const sk = this.semesterKey;
            if (!y || !sk) {
                return [];
            }

            return this.allBatches.filter(
                (b) => String(b.year_id) === String(y) && String(b.semester_key ?? '') === String(sk),
            );
        },
        onYearChange() {
            this.semesterKey = '';
            this.batchId = '';
            this.rows = [];
        },
        onSemesterChange() {
            this.batchId = '';
            this.rows = [];
        },
        onBatchChange() {
            this.q = '';
            this.fetchRows();
        },
        async fetchRows() {
            this.rows = [];
            if (!this.batchId || !this.bulkStudentsUrl) {
                return;
            }
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.bulkStudentsUrl);
                url.searchParams.set('batch_id', this.batchId);
                if (this.includeTransferred) {
                    url.searchParams.set('include_transferred', '1');
                }
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const data = r.ok ? await r.json() : [];
                this.rows = Array.isArray(data)
                    ? data.map((row) => ({
                        ...row,
                        concession: String(row.prefill_concession ?? '0'),
                    }))
                    : [];
                if (!this.baseTuition || String(this.baseTuition).trim() === '') {
                    const firstWithTotal = this.rows.find((row) => String(row.prefill_total ?? '').trim() !== '');
                    if (firstWithTotal) {
                        this.baseTuition = String(firstWithTotal.prefill_total);
                    }
                }
            } catch {
                this.rows = [];
            } finally {
                this.loading = false;
            }
        },
        parseCents(raw) {
            return parseMoneyToCents(raw);
        },
        centsToStr(c) {
            return centsToWholeRupeesStr(c);
        },
        get grossCents() {
            return this.parseCents(this.baseTuition);
        },
        concessionCents(row) {
            return this.parseCents(row.concession) ?? 0;
        },
        finalCentsForRow(row) {
            const g = this.grossCents;
            if (g === null) {
                return null;
            }

            return Math.max(0, g - this.concessionCents(row));
        },
        totalFeesDisplay() {
            const g = this.grossCents;
            if (g === null || g <= 0) {
                return '—';
            }

            return this.centsToStr(g);
        },
        rowFinalDisplay(row) {
            const c = this.finalCentsForRow(row);
            if (c === null) {
                return '—';
            }
            if (c < 0) {
                return '—';
            }

            return this.centsToStr(c);
        },
        validateSubmit(evt) {
            if (!this.batchId) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Select academic year, semester, and section first.');

                return false;
            }
            const g = this.grossCents;
            if (g === null || g <= 0) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('Enter a valid total fee for the class.');

                return false;
            }
            if (!this.rows.length) {
                evt.preventDefault();
                // eslint-disable-next-line no-alert
                alert('This section has no students to bill.');

                return false;
            }
            for (const row of this.rows) {
                const cc = this.concessionCents(row);
                if (cc < 0) {
                    evt.preventDefault();
                    // eslint-disable-next-line no-alert
                    alert('Concession cannot be negative.');

                    return false;
                }
                if (cc > g) {
                    evt.preventDefault();
                    // eslint-disable-next-line no-alert
                    alert('Concession cannot exceed the total fee for any student.');

                    return false;
                }
                const f = this.finalCentsForRow(row);
                if (f === null || f < 0) {
                    evt.preventDefault();
                    // eslint-disable-next-line no-alert
                    alert('Each row must have a valid final fee (zero is allowed for a full 100% concession).');

                    return false;
                }
            }

            return true;
        },
    }));

    Alpine.data('voidReceiptSearch', (initial = {}) => ({
        lookupUrl: String(initial.lookupUrl ?? ''),
        receiptNo: String(initial.receiptNo ?? '').replace(/\D/g, ''),
        receipts: [],
        loading: false,
        debounce: null,
        fetchAbort: null,
        init() {
            if (this.receiptNo.trim() !== '') {
                this.fetchReceipts();
            }
        },
        onInput() {
            this.receiptNo = String(this.receiptNo ?? '').replace(/\D/g, '');
            this.queueSearch();
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.receiptNo || '').trim();
            if (qq === '') {
                this.receipts = [];
                this.loading = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.debounce = setTimeout(() => this.fetchReceipts(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchReceipts() {
            if (!this.lookupUrl) {
                return;
            }
            const qq = (this.receiptNo || '').trim();
            if (qq === '') {
                this.receipts = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.lookupUrl);
                url.searchParams.set('q', qq);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                const data = r.ok ? await r.json() : { receipts: [] };
                this.receipts = Array.isArray(data.receipts) ? data.receipts : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.receipts = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
    }));

    Alpine.data('receiptsStudentPicker', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        studentId: String(initial.studentId ?? ''),
        selectedLabel: String(initial.selectedLabel ?? ''),
        q: String(initial.selectedLabel ?? ''),
        students: [],
        loading: false,
        open: false,
        debounce: null,
        fetchAbort: null,
        init() {
            if (this.q.trim() !== '') {
                this.fetchStudents();
            }
        },
        rowLabel(row) {
            return feePickerRowLabel(row);
        },
        rowPrimary(row) {
            return feePickerRowPrimary(row);
        },
        rowOutstanding(row) {
            return feePickerRowOutstanding(row);
        },
        selectedDisplayLabel(row) {
            if (!row) {
                return '';
            }
            const rollDisp = rollLabelFromRow(row);
            const roll = rollDisp ? `${rollDisp} — ` : '';

            return roll + (row.full_name ?? '');
        },
        onSearchInput() {
            if (this.selectedLabel && this.q !== this.selectedLabel) {
                this.studentId = '';
                this.selectedLabel = '';
            }
            this.queueSearch();
        },
        onFocus() {
            const qq = (this.q || '').trim();
            if (qq === '') {
                return;
            }
            this.open = true;
            if (this.students.length === 0 && !this.loading) {
                this.fetchStudents();
            }
        },
        closeDropdown() {
            this.open = false;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];
                this.loading = false;
                this.open = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.open = true;
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                url.searchParams.set('q', qq);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.selectedLabel = this.selectedDisplayLabel(row);
            this.q = this.selectedLabel;
            this.students = [];
            this.open = false;
        },
    }));

    Alpine.data('editFundsForm', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        chargesUrlTemplate: String(initial.chargesUrlTemplate ?? ''),
        studentId: String(initial.studentId ?? ''),
        selectedLabel: String(initial.selectedLabel ?? ''),
        selectedSection: String(initial.selectedSection ?? ''),
        q: String(initial.selectedLabel ?? ''),
        students: [],
        charges: [],
        loading: false,
        chargesLoading: false,
        open: false,
        debounce: null,
        fetchAbort: null,
        chargesAbort: null,
        init() {
            if (this.studentId) {
                this.loadCharges();
            }
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const rollDisp = rollLabelFromRow(row);
            const roll = rollDisp ? `${rollDisp} — ` : '';
            const section = row.section_label ? ` · ${row.section_label}` : '';

            return roll + (row.full_name ?? '') + section;
        },
        selectedDisplayLabel(row) {
            if (!row) {
                return '';
            }
            const rollDisp = rollLabelFromRow(row);
            const roll = rollDisp ? `${rollDisp} — ` : '';

            return roll + (row.full_name ?? '');
        },
        onSearchInput() {
            if (this.selectedLabel && this.q !== this.selectedLabel) {
                this.studentId = '';
                this.selectedLabel = '';
                this.selectedSection = '';
                this.charges = [];
            }
            this.queueSearch();
        },
        onFocus() {
            const qq = (this.q || '').trim();
            if (qq === '') {
                return;
            }
            this.open = true;
            if (this.students.length === 0 && !this.loading) {
                this.fetchStudents();
            }
        },
        closeDropdown() {
            this.open = false;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];
                this.loading = false;
                this.open = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.open = true;
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                url.searchParams.set('q', qq);
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.selectedLabel = this.selectedDisplayLabel(row);
            this.selectedSection = row.section_label ? String(row.section_label) : '';
            this.q = this.selectedLabel;
            this.students = [];
            this.open = false;
            const url = new URL(window.location.href);
            url.searchParams.set('student_id', this.studentId);
            window.history.replaceState({}, '', url.toString());
            this.loadCharges();
        },
        clearStudent() {
            this.studentId = '';
            this.selectedLabel = '';
            this.selectedSection = '';
            this.q = '';
            this.charges = [];
            const url = new URL(window.location.href);
            url.searchParams.delete('student_id');
            window.history.replaceState({}, '', url.toString());
        },
        chargesUrl() {
            if (!this.studentId || !this.chargesUrlTemplate) {
                return '';
            }

            return this.chargesUrlTemplate.replace('__STUDENT__', this.studentId);
        },
        async loadCharges() {
            const url = this.chargesUrl();
            if (!url) {
                this.charges = [];

                return;
            }
            if (this.chargesAbort) {
                this.chargesAbort.abort();
            }
            this.chargesAbort = new AbortController();
            const { signal } = this.chargesAbort;
            this.chargesLoading = true;
            try {
                const r = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                if (!r.ok) {
                    this.charges = [];

                    return;
                }
                const data = await r.json();
                this.charges = Array.isArray(data.charges) ? data.charges : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.charges = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.chargesLoading = false;
                    this.chargesAbort = null;
                }
            }
        },
    }));

    Alpine.data('challansStudentPicker', (initial = {}) => ({
        studentsUrl: String(initial.studentsUrl ?? ''),
        todayDueOn: String(initial.todayDueOn ?? ''),
        initialDueOn: String(initial.initialDueOn ?? ''),
        dueOn: '',
        batchId: String(initial.batchId ?? ''),
        studentId: String(initial.studentId ?? ''),
        selectedLabel: String(initial.selectedLabel ?? ''),
        liveTarget: String(initial.liveTarget ?? ''),
        activePreset: String(initial.activePreset ?? ''),
        q: '',
        students: [],
        loading: false,
        open: false,
        debounce: null,
        fetchAbort: null,
        filterAbort: null,
        filterPending: false,
        challanTotal: 0,
        init() {
            this.dueOn = this.initialDueOn || this.todayDueOn || '';
        },
        fmtMoney(n) {
            const v = Number(n);
            if (Number.isNaN(v)) {
                return '0';
            }

            return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Math.round(v));
        },
        recalcChallanTotal() {
            let sum = 0;
            this.$root.querySelectorAll('.challan-fee-input').forEach((el) => {
                const raw = String(el.value ?? '').trim();
                if (raw === '') {
                    return;
                }
                const v = Math.round(parseFloat(raw));
                if (Number.isNaN(v)) {
                    return;
                }
                const whole = Math.max(0, v);
                if (String(whole) !== raw) {
                    el.value = String(whole);
                }
                if (whole > 0) {
                    sum += whole;
                }
            });
            this.challanTotal = Math.round(sum);
        },
        resetChallanAmounts() {
            this.$root.querySelectorAll('.challan-fee-input').forEach((el) => {
                el.value = '0';
            });
            this.recalcChallanTotal();
        },
        resetChallanDueDateToToday() {
            const dueInput = this.$refs.manualDueOn instanceof HTMLInputElement
                ? this.$refs.manualDueOn
                : this.$root.querySelector('input[name="due_on"]');
            if (!(dueInput instanceof HTMLInputElement) || dueInput.type !== 'date') {
                return;
            }
            const fallbackToday = (() => {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            })();
            const target = this.todayDueOn || fallbackToday;
            this.dueOn = target;
            dueInput.value = target;
            dueInput.dispatchEvent(new Event('input', { bubbles: true }));
            dueInput.dispatchEvent(new Event('change', { bubbles: true }));
            // Hard check: force value again after Alpine/DOM settles.
            this.$nextTick(() => {
                if (dueInput.value !== target) {
                    dueInput.value = target;
                }
                if (this.dueOn !== target) {
                    this.dueOn = target;
                }
            });
        },
        resetManualChallanForm() {
            this.resetChallanAmounts();
            this.resetChallanDueDateToToday();
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const rollDisp = rollLabelFromRow(row);
            const roll = rollDisp ? `${rollDisp} — ` : '';
            const section = row.section_label ? ` · ${row.section_label}` : '';

            return roll + (row.full_name ?? '') + section;
        },
        onSearchInput() {
            if (this.selectedLabel && this.q !== this.selectedLabel) {
                this.studentId = '';
                this.selectedLabel = '';
                this.batchId = '';
                this.resetManualChallanForm();
            }
            this.queueSearch();
        },
        onFocus() {
            const qq = (this.q || '').trim();
            if (qq !== '') {
                this.open = true;
                if (this.students.length === 0 && !this.loading) {
                    this.fetchStudents();
                }

                return;
            }
            if (this.batchId) {
                this.open = true;
                if (this.students.length === 0 && !this.loading) {
                    this.fetchStudents();
                }
            }
        },
        onBatchChange() {
            this.studentId = '';
            this.selectedLabel = '';
            this.resetManualChallanForm();
            this.queueSearch();
            if (this.liveTarget) {
                this.submitFilters();
            }
        },
        closeDropdown() {
            this.open = false;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if ((!this.batchId && qq === '') || (!this.batchId && qq.length < 2)) {
                this.students = [];
                this.loading = false;
                this.open = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.open = true;
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (!this.batchId && (qq === '' || qq.length < 2)) {
                this.students = [];

                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                if (this.batchId) {
                    url.searchParams.set('batch_id', this.batchId);
                }
                if (qq) {
                    url.searchParams.set('q', qq);
                }
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                this.students = r.ok ? await r.json() : [];
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        pick(row) {
            const nextStudentId = String(row.student_id);
            const studentChanged = nextStudentId !== this.studentId;
            this.studentId = nextStudentId;
            this.selectedLabel = this.rowLabel(row);
            this.q = this.selectedLabel;
            if (row.batch_id) {
                this.batchId = String(row.batch_id);
            }
            if (studentChanged) {
                this.resetManualChallanForm();
            }
            this.students = [];
            this.open = false;
            if (this.liveTarget) {
                this.submitFilters();
            }
        },
        clearStudent(options = {}) {
            this.studentId = '';
            this.selectedLabel = '';
            this.q = '';
            this.batchId = '';
            this.students = [];
            this.open = false;
            this.resetManualChallanForm();
            if (this.liveTarget) {
                this.submitFilters();
            }
            if (options.reload) {
                window.location.reload();
            }
        },
        setPreset(preset) {
            this.activePreset = String(preset);
            const fromInput = this.$el.querySelector('[name="from"]');
            const toInput = this.$el.querySelector('[name="to"]');
            if (fromInput instanceof HTMLInputElement) {
                fromInput.value = '';
            }
            if (toInput instanceof HTMLInputElement) {
                toInput.value = '';
            }
            this.submitFilters();
        },
        applyCustomRange() {
            this.activePreset = '';
            this.submitFilters();
        },
        submitFilters() {
            const form = this.$el.matches('form') ? this.$el : this.$el.closest('form');
            if (!form) {
                return;
            }
            if (!this.liveTarget) {
                form.requestSubmit();
                return;
            }
            const params = new URLSearchParams(new FormData(form));
            params.delete('preset');
            params.delete('from');
            params.delete('to');
            if (this.activePreset) {
                params.set('preset', this.activePreset);
            } else {
                const fromInput = form.querySelector('[name="from"]');
                const toInput = form.querySelector('[name="to"]');
                if (fromInput instanceof HTMLInputElement && fromInput.value.trim() !== '') {
                    params.set('from', fromInput.value.trim());
                }
                if (toInput instanceof HTMLInputElement && toInput.value.trim() !== '') {
                    params.set('to', toInput.value.trim());
                }
            }
            const action = form.getAttribute('action') || window.location.pathname;
            const query = params.toString();
            const url = query !== '' ? `${action}?${query}` : action;
            this.fetchFilterResults(url);
        },
        async fetchFilterResults(url) {
            const target = document.getElementById(this.liveTarget);
            if (!target) {
                window.location.href = url;
                return;
            }
            if (this.filterAbort) {
                this.filterAbort.abort();
            }
            this.filterAbort = new AbortController();
            const { signal } = this.filterAbort;
            this.filterPending = true;
            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                    signal,
                });
                if (!response.ok) {
                    throw new Error(`Live filter failed (${response.status})`);
                }
                const html = await response.text();
                target.innerHTML = html;
                if (typeof Alpine !== 'undefined' && typeof Alpine.initTree === 'function') {
                    Alpine.initTree(target);
                }
                history.replaceState(null, '', url);
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    console.error(error);
                }
            } finally {
                this.filterPending = false;
            }
        },
    }));

    Alpine.data('sessionalMarksheetForm', (initial = {}) => ({
        components: Array.isArray(initial.components) ? initial.components : [],
        attendanceByStudent: {},
        marks: {},
        studentIds: [],
        activeCell: null,
        teacherMarksByOwner: initial.teacherMarksByOwner ?? {},
        teacherSheetSummaries: initial.teacherSheetSummaries ?? {},
        loadStatus: '',
        loadStatusType: 'success',
        init() {
            const savedMarks = initial.savedMarks ?? {};
            this.studentIds = [];
            (Array.isArray(initial.students) ? initial.students : []).forEach((row) => {
                const studentId = String(row.student_id);
                this.studentIds.push(studentId);
                this.attendanceByStudent[studentId] = row.attendance_pct;
                this.marks[studentId] = this.normalizeSavedStudentMarks(
                    savedMarks[row.student_id] ?? savedMarks[studentId] ?? {},
                );
            });
        },
        normalizeSavedStudentMarks(saved = {}) {
            return {
                assignment_1: saved.assignment_1 ?? '',
                assignment_2: saved.assignment_2 ?? '',
                quiz_1: saved.quiz_1 ?? '',
                quiz_2: saved.quiz_2 ?? '',
                presentation: saved.presentation ?? '',
                mid_term: saved.mid_term_absent ? 'A' : (saved.mid_term ?? ''),
                mid_term_absent: Boolean(saved.mid_term_absent),
            };
        },
        loadTeacherMarks(teacherId) {
            const ownerKey = String(teacherId);
            const summary = this.teacherSheetSummaries[ownerKey] ?? {};
            const teacherName = summary.name ?? `Teacher #${ownerKey}`;
            const packed = this.teacherMarksByOwner[ownerKey] ?? {};
            const studentKeys = Object.keys(packed);

            if (studentKeys.length === 0) {
                this.loadStatusType = 'warning';
                this.loadStatus = `No saved working sheet marks found for ${teacherName} yet. Ask the teacher to save their sheet first.`;
                return;
            }

            this.studentIds.forEach((studentId) => {
                const saved = packed[studentId] ?? packed[Number(studentId)] ?? {};
                const normalized = this.normalizeSavedStudentMarks(saved);
                this.marks[studentId] = {
                    ...(this.marks[studentId] ?? {}),
                    ...normalized,
                };

                this.editableMarkKeys().forEach((key) => {
                    const input = this.$root.querySelector(this.markInputSelector(studentId, key));
                    if (!(input instanceof HTMLInputElement)) {
                        return;
                    }
                    input.value = key === 'mid_term' && normalized.mid_term_absent
                        ? 'A'
                        : String(normalized[key] ?? '');
                });
            });

            this.loadStatusType = 'success';
            this.loadStatus = `Loaded ${teacherName}'s working sheet into the finalize form. Click Save marks to keep these on the official sheet.`;
        },
        cellKey(studentId, key) {
            return `${String(studentId)}:${key}`;
        },
        isActiveCell(studentId, key) {
            return this.activeCell === this.cellKey(studentId, key);
        },
        isActiveRow(studentId) {
            return this.activeCell !== null && String(this.activeCell).startsWith(`${String(studentId)}:`);
        },
        setActiveCell(studentId, key) {
            this.activeCell = this.cellKey(studentId, key);
        },
        clearActiveCell(studentId, key) {
            if (this.activeCell === this.cellKey(studentId, key)) {
                this.activeCell = null;
            }
        },
        editableMarkKeys() {
            return this.components
                .filter((component) => component.key !== 'attendance')
                .map((component) => component.key);
        },
        markInputSelector(studentId, key) {
            return `input[name="marks[${String(studentId)}][${key}]"]`;
        },
        focusMarkInput(studentId, key) {
            const input = this.$root.querySelector(this.markInputSelector(studentId, key));
            if (!(input instanceof HTMLInputElement) || input.disabled) {
                return false;
            }
            input.focus();
            input.select();
            this.setActiveCell(studentId, key);
            return true;
        },
        navigateMarkColumn(studentId, key, direction) {
            const currentIndex = this.studentIds.indexOf(String(studentId));
            if (currentIndex < 0) {
                return;
            }

            const step = direction === 'up' ? -1 : 1;
            let nextIndex = currentIndex + step;
            while (nextIndex >= 0 && nextIndex < this.studentIds.length) {
                const nextStudentId = this.studentIds[nextIndex];
                if (this.focusMarkInput(nextStudentId, key)) {
                    return;
                }
                nextIndex += step;
            }
        },
        navigateMarkRow(studentId, key, direction) {
            const keys = this.editableMarkKeys();
            const currentIndex = keys.indexOf(key);
            if (currentIndex < 0) {
                return;
            }

            const step = direction === 'left' ? -1 : 1;
            let nextIndex = currentIndex + step;
            while (nextIndex >= 0 && nextIndex < keys.length) {
                if (this.focusMarkInput(studentId, keys[nextIndex])) {
                    return;
                }
                nextIndex += step;
            }
        },
        maxWeightFor(key) {
            const component = this.components.find((item) => item.key === key);
            if (!component) {
                return null;
            }
            const value = Number(component.weight);
            return Number.isFinite(value) && value > 0 ? value : null;
        },
        isMidTermAbsent(studentId) {
            return Boolean(this.marks[String(studentId)]?.mid_term_absent);
        },
        midTermFieldValue(studentId) {
            const studentKey = String(studentId);
            if (this.isMidTermAbsent(studentKey)) {
                return 'A';
            }

            return this.marks[studentKey]?.mid_term ?? '';
        },
        setMidTermAbsent(studentId, absent) {
            const studentKey = String(studentId);
            if (!this.marks[studentKey]) {
                this.marks[studentKey] = {};
            }
            this.marks[studentKey].mid_term_absent = Boolean(absent);
            this.marks[studentKey].mid_term = absent ? 'A' : '';
        },
        toggleMidTermAbsent(studentId) {
            this.setMidTermAbsent(studentId, ! this.isMidTermAbsent(studentId));
        },
        onMidTermBlur(studentId, event) {
            const studentKey = String(studentId);
            const raw = String(event.target?.value ?? '').trim();
            if (raw.toLowerCase() === 'a') {
                this.setMidTermAbsent(studentKey, true);
                event.target.value = 'A';
            }
        },
        weightedValue(studentId, key) {
            if (key === 'mid_term' && this.isMidTermAbsent(studentId)) {
                return null;
            }
            if (key === 'attendance') {
                const pct = this.attendanceByStudent[String(studentId)];
                if (pct === null || pct === undefined || pct === '') {
                    return null;
                }
                const ratio = Math.max(0, Math.min(1, Number(pct) / 100));
                return Math.round(ratio * 2 * 100) / 100;
            }
            const maxWeight = this.maxWeightFor(key);
            const raw = this.marks[String(studentId)]?.[key];
            const entered = raw === '' || raw === undefined || raw === null || String(raw).toLowerCase() === 'a'
                ? null
                : Number(raw);
            if (entered === null || maxWeight === null) {
                return null;
            }
            return Math.round(Math.max(0, Math.min(maxWeight, entered)) * 100) / 100;
        },
        midTermDisplay(studentId) {
            if (this.isMidTermAbsent(studentId)) {
                return 'A';
            }
            const weighted = this.weightedValue(studentId, 'mid_term');
            return weighted === null ? '—' : weighted.toFixed(2);
        },
        attendanceCell(studentId) {
            const weighted = this.weightedValue(studentId, 'attendance');
            return weighted === null ? '—' : weighted.toFixed(2);
        },
        sessionalSubtotalCell(studentId) {
            let sum = 0;
            let hasValue = false;
            this.components.forEach((component) => {
                if (component.key === 'mid_term') {
                    return;
                }
                const value = this.weightedValue(studentId, component.key);
                if (value !== null) {
                    sum += value;
                    hasValue = true;
                }
            });
            return hasValue ? sum.toFixed(2) : '—';
        },
        totalCell(studentId) {
            let sum = 0;
            let hasValue = false;
            if (this.isMidTermAbsent(studentId)) {
                hasValue = true;
            }
            this.components.forEach((component) => {
                const value = this.weightedValue(studentId, component.key);
                if (value !== null) {
                    sum += value;
                    hasValue = true;
                }
            });
            return hasValue ? sum.toFixed(2) : '—';
        },
        onMarkInput(studentId, key, event) {
            const studentKey = String(studentId);
            if (!this.marks[studentKey]) {
                this.marks[studentKey] = {};
            }

            const raw = String(event.target.value ?? '');
            const trimmed = raw.trim();

            if (key === 'mid_term') {
                if (trimmed === '') {
                    this.marks[studentKey].mid_term_absent = false;
                    this.marks[studentKey].mid_term = '';
                    return;
                }

                if (/^a$/i.test(trimmed)) {
                    this.setMidTermAbsent(studentKey, true);
                    event.target.value = 'A';
                    return;
                }

                // Typing toward a number while previously absent clears absent.
                this.marks[studentKey].mid_term_absent = false;

                if (!/^\d*\.?\d*$/.test(trimmed)) {
                    // Keep only valid numeric draft (and allow a single trailing dot).
                    const cleaned = trimmed.replace(/[^0-9.]/g, '');
                    const parts = cleaned.split('.');
                    const normalized = parts.length <= 1
                        ? cleaned
                        : `${parts[0]}.${parts.slice(1).join('')}`;
                    event.target.value = normalized;
                    this.marks[studentKey].mid_term = normalized;
                    return;
                }
            }

            if (raw === '' || raw === null) {
                this.marks[studentKey][key] = '';
                return;
            }

            const entered = Number(raw);
            if (!Number.isFinite(entered)) {
                return;
            }

            if (entered < 0) {
                this.marks[studentKey][key] = '0';
                event.target.value = '0';
                return;
            }

            const maxWeight = this.maxWeightFor(key);
            if (maxWeight !== null && entered > maxWeight) {
                const component = this.components.find((item) => item.key === key);
                const label = component?.label ?? 'this component';
                // eslint-disable-next-line no-alert
                alert(`${label} cannot exceed ${maxWeight}`);
                const capped = String(maxWeight);
                this.marks[studentKey][key] = capped;
                event.target.value = capped;
            } else {
                this.marks[studentKey][key] = raw;
            }
        },
        validateMarks() {
            for (const studentId of Object.keys(this.marks)) {
                for (const component of this.components) {
                    if (component.key === 'attendance') {
                        continue;
                    }
                    if (component.key === 'mid_term' && this.isMidTermAbsent(studentId)) {
                        continue;
                    }

                    const maxWeight = this.maxWeightFor(component.key);
                    const raw = this.marks[studentId]?.[component.key];
                    if (raw === '' || raw === undefined || raw === null) {
                        continue;
                    }

                    const entered = Number(raw);
                    if (Number.isFinite(entered) && maxWeight !== null && entered > maxWeight) {
                        const label = component.label ?? component.key;
                        // eslint-disable-next-line no-alert
                        alert(`${label} cannot exceed ${maxWeight}`);
                        return false;
                    }
                }
            }

            return true;
        },
    }));

    Alpine.data('lmsBatchStudentList', (initial = {}) => ({
        studentsUrl: initial.studentsUrl ?? '',
        feeRecordTemplate: initial.feeRecordTemplate ?? null,
        batchId: String(initial.batchId ?? ''),
        academicYearId: String(initial.academicYearId ?? ''),
        semesterKey: String(initial.semesterKey ?? ''),
        requireBatch: initial.requireBatch !== false,
        requirePlacement: initial.requirePlacement === true,
        students: [],
        studentId: String(initial.studentId ?? ''),
        selectedLabel: initial.selectedLabel ?? '',
        q: '',
        loading: false,
        open: false,
        debounce: null,
        fetchAbort: null,
        hasPlacementScope() {
            if (this.batchId) {
                return true;
            }
            if (this.requirePlacement) {
                return Boolean(this.academicYearId && this.semesterKey);
            }

            return !this.requireBatch;
        },
        init() {
            this.$watch('q', () => this.queueSearch());
            if (!this.hasPlacementScope()) {
                return;
            }
            if (!this.requirePlacement && !this.requireBatch && !this.batchId && !this.q.trim()) {
                return;
            }
            this.fetchList().then(() => {
                if (!this.studentId || this.selectedLabel) {
                    return;
                }
                const row = this.students.find((s) => String(s.student_id) === String(this.studentId));
                if (row) {
                    this.selectedLabel = this.rowLabel(row);
                }
            });
        },
        onSearchInput() {
            if (this.selectedLabel && this.q !== this.selectedLabel) {
                this.studentId = '';
                this.selectedLabel = '';
            }
            this.queueSearch();
        },
        onFocus() {
            if (!this.hasPlacementScope()) {
                return;
            }
            this.open = true;
            if (this.students.length === 0 && !this.loading) {
                this.fetchList();
            }
        },
        closeDropdown() {
            this.open = false;
        },
        clearStudent() {
            this.studentId = '';
            this.selectedLabel = '';
            this.q = '';
            this.students = [];
            this.open = false;
        },
        rowLabel(row) {
            if (!row) {
                return '';
            }
            const rollDisp = rollLabelFromRow(row);
            const roll = rollDisp ? `${rollDisp} — ` : '';
            const adm = row.admission_no ? ` (${row.admission_no})` : '';
            const section = row.section_label ? ` · ${row.section_label}` : '';

            return roll + (row.full_name ?? '') + adm + section;
        },
        pick(row) {
            this.studentId = String(row.student_id);
            this.selectedLabel = this.rowLabel(row);
            this.q = this.selectedLabel;
            if (!this.requireBatch && row.batch_id) {
                this.batchId = String(row.batch_id);
            }
            this.open = false;
        },
        async loadBatch() {
            if (this.requireBatch) {
                this.studentId = '';
                this.selectedLabel = '';
                this.q = '';
                this.students = [];
                if (!this.batchId) {
                    return;
                }
            }
            await this.fetchList();
        },
        queueSearch() {
            clearTimeout(this.debounce);
            if (!this.hasPlacementScope()) {
                this.students = [];
                this.open = false;

                return;
            }
            this.open = true;
            this.debounce = setTimeout(() => this.fetchList(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchList() {
            if (!this.studentsUrl) {
                return;
            }
            const qq = (this.q || '').trim();
            if (!this.hasPlacementScope()) {
                return;
            }
            if (!this.requirePlacement && !this.requireBatch && !this.batchId && !qq) {
                this.students = [];

                return;
            }
            if (qq !== '' && qq.length < LMS_STUDENT_SEARCH_MIN_LENGTH) {
                return;
            }
            if (this.selectedLabel && qq === this.selectedLabel) {
                return;
            }
            if (this.fetchAbort) {
                this.fetchAbort.abort();
            }
            this.fetchAbort = new AbortController();
            const { signal } = this.fetchAbort;
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.studentsUrl);
                if (this.batchId) {
                    url.searchParams.set('batch_id', this.batchId);
                } else {
                    if (this.academicYearId) {
                        url.searchParams.set('academic_year_id', this.academicYearId);
                    }
                    if (this.semesterKey) {
                        url.searchParams.set('semester_key', this.semesterKey);
                    }
                }
                if (qq) {
                    url.searchParams.set('q', qq);
                }
                const r = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal,
                });
                if (signal.aborted) {
                    return;
                }
                if (!r.ok) {
                    throw new Error('bad response');
                }
                this.students = await r.json();
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                }
            } finally {
                if (!signal.aborted) {
                    this.loading = false;
                    this.fetchAbort = null;
                }
            }
        },
        reportUrl() {
            if (!this.studentId || !this.feeRecordTemplate) {
                return '#';
            }

            return this.feeRecordTemplate.replace('999999999', String(this.studentId));
        },
    }));

    Alpine.data('sectionTransferPage', (initial = {}) => ({
        batches: Array.isArray(initial.batches) ? initial.batches : [],
        enrollmentsUrl: String(initial.enrollmentsUrl || ''),
        srcYear: '',
        srcLevel: '',
        srcBatch: '',
        tgtYear: '',
        tgtLevel: '',
        tgtBatch: '',
        rows: [],
        q: '',
        picked: [],
        loading: false,
        init() {
            const sb = initial.initialSourceBatch;
            const tb = initial.initialTargetBatch;
            if (sb) {
                const b = this.batches.find((x) => String(x.id) === String(sb));
                if (b) {
                    this.srcYear = String(b.academic_year_id);
                    this.srcLevel = String(b.academic_level_id);
                    this.$nextTick(() => {
                        this.srcBatch = String(b.id);
                        this.onSrcBatch();
                    });
                }
            }
            if (tb) {
                const b = this.batches.find((x) => String(x.id) === String(tb));
                if (b) {
                    this.tgtYear = String(b.academic_year_id);
                    this.tgtLevel = String(b.academic_level_id);
                    this.$nextTick(() => {
                        this.tgtBatch = String(b.id);
                    });
                }
            }
        },
        termLabel(t) {
            if (t === 'spring') return 'Spring';
            if (t === 'fall') return 'Fall';
            return 'Term not set';
        },
        filterBatches(year, level) {
            const y = String(year);
            const l = String(level);
            return this.batches.filter((b) => String(b.academic_year_id) === y && String(b.academic_level_id) === l);
        },
        get srcBatchOptions() {
            return this.filterBatches(this.srcYear, this.srcLevel);
        },
        get tgtBatchOptions() {
            return this.filterBatches(this.tgtYear, this.tgtLevel).filter((b) => String(b.id) !== String(this.srcBatch));
        },
        get allSelected() {
            const visible = this.filteredRows;
            return visible.length > 0 && visible.every((r) => this.picked.includes(String(r.student_id)));
        },
        get canSubmit() {
            return Boolean(this.srcBatch && this.tgtBatch && this.srcBatch !== this.tgtBatch && this.picked.length > 0);
        },
        get filteredRows() {
            return filterRowsByStudentQuery(this.rows, this.q);
        },
        onSrcYearLevel() {
            this.srcBatch = '';
            this.rows = [];
            this.picked = [];
            this.q = '';
        },
        onTgtYearLevel() {
            const opts = this.tgtBatchOptions.map((b) => String(b.id));
            if (!opts.includes(String(this.tgtBatch))) {
                this.tgtBatch = '';
            }
        },
        onSrcBatch() {
            this.rows = [];
            this.picked = [];
            this.q = '';
            if (!this.srcBatch || !this.enrollmentsUrl) {
                return;
            }
            const b = this.batches.find((x) => String(x.id) === String(this.srcBatch));
            if (b) {
                this.tgtYear = String(b.academic_year_id);
                this.tgtLevel = String(b.academic_level_id);
                if (String(this.tgtBatch) === String(this.srcBatch)) {
                    this.tgtBatch = '';
                }
            }
            this.loadRows();
        },
        toggleAll(ev) {
            const visible = this.filteredRows.map((r) => String(r.student_id));
            if (ev.target.checked) {
                this.picked = [...new Set([...this.picked, ...visible])];
            } else {
                this.picked = this.picked.filter((id) => !visible.includes(id));
            }
        },
        async loadRows() {
            this.loading = true;
            try {
                const url = lmsRequestUrl(this.enrollmentsUrl);
                url.searchParams.set('batch_id', this.srcBatch);
                const r = await fetch(url.toString(), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                this.rows = r.ok ? await r.json() : [];
            } catch {
                this.rows = [];
            } finally {
                this.loading = false;
            }
        },
        prepareSubmit(ev) {
            if (!this.canSubmit) {
                ev.preventDefault();
                return;
            }
            const form = ev.target;
            form.querySelectorAll('input[name^="student_ids"]').forEach((el) => el.remove());
            this.picked.forEach((id) => {
                const h = document.createElement('input');
                h.type = 'hidden';
                h.name = 'student_ids[]';
                h.value = id;
                form.appendChild(h);
            });
        },
    }));
}
