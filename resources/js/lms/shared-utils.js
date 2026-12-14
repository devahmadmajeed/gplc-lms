export function newUid() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }

    return `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

export function lmsRollPrefix() {
    const raw = String(window.lmsRollPrefix ?? 'PLC-').trim();
    if (raw === '') {
        return '';
    }

    return raw.endsWith('-') ? raw : `${raw.replace(/-+$/, '')}-`;
}

export function lmsRequestUrl(raw) {
    const value = String(raw ?? '').trim();
    if (value === '') {
        return null;
    }

    const parsed = new URL(value, window.location.origin);
    parsed.protocol = window.location.protocol;
    parsed.host = window.location.host;

    return parsed;
}

export const LMS_STUDENT_SEARCH_DEBOUNCE_MS = 300;
export const LMS_STUDENT_SEARCH_MIN_LENGTH = 2;

export function formatPakistanCnic(value) {
    const digits = String(value ?? '').replace(/\D/g, '').slice(0, 13);
    if (digits.length <= 5) {
        return digits;
    }
    if (digits.length <= 12) {
        return `${digits.slice(0, 5)}-${digits.slice(5)}`;
    }

    return `${digits.slice(0, 5)}-${digits.slice(5, 12)}-${digits.slice(12)}`;
}

export function plcRollSummary(raw) {
    const t = String(raw ?? '').trim();
    if (!t) {
        return '—';
    }
    const pref = lmsRollPrefix();
    let core = t;
    if (pref !== '' && t.toLowerCase().startsWith(pref.toLowerCase())) {
        core = t.slice(pref.length).trim();
    }

    return core ? `${pref}${core}` : '—';
}

export function rollLabelFromRow(row) {
    if (row?.roll_display) {
        return row.roll_display;
    }
    if (!row?.roll_no) {
        return '';
    }

    return `${lmsRollPrefix()}${row.roll_no}`;
}

export function feePickerRowPrimary(row, { includeSection = true } = {}) {
    if (!row) {
        return '';
    }
    const rollDisp = rollLabelFromRow(row);
    const roll = rollDisp ? `${rollDisp} — ` : '';
    const section = includeSection && row.section_label ? ` · ${row.section_label}` : '';

    return roll + (row.full_name ?? '') + section;
}

export function feePickerRowOutstanding(row) {
    const amount = Number(row?.outstanding ?? 0);
    if (Number.isNaN(amount) || amount <= 0) {
        return '';
    }

    return row.outstanding_display ? `Due ${row.outstanding_display}` : `Due ${amount}`;
}

export function feePickerRowLabel(row, options = {}) {
    const primary = feePickerRowPrimary(row, options);
    const due = feePickerRowOutstanding(row);

    return due ? `${primary} · ${due}` : primary;
}

export function filterRowsByStudentQuery(rows, query) {
    const qq = String(query ?? '').trim().toLowerCase();
    if (!qq) {
        return rows;
    }

    return rows.filter((row) => {
        const hay = [
            row.full_name,
            row.roll_display,
            row.roll_no,
            row.admission_no,
            rollLabelFromRow(row),
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return hay.includes(qq);
    });
}

/** Parse money input to whole-rupee cents (multiples of 100). */
export function parseMoneyToCents(raw) {
    const s = String(raw ?? '')
        .replace(/,/g, '')
        .trim();
    if (s === '') {
        return null;
    }
    if (!/^\d+(\.\d*)?$/.test(s)) {
        return null;
    }
    const parts = s.split('.', 2);
    const w = parseInt(parts[0] || '0', 10);
    const frac = parts[1] || '';
    let cents;
    if (frac.length <= 2) {
        cents = w * 100 + parseInt((frac + '00').slice(0, 2), 10);
    } else {
        const d0 = parseInt(frac[0] || '0', 10);
        const d1 = parseInt(frac[1] || '0', 10);
        const d2 = parseInt(frac[2] || '0', 10);
        let minor = d0 * 10 + d1;
        if (d2 >= 5) {
            minor += 1;
        }
        let wAdj = w;
        if (minor >= 100) {
            minor -= 100;
            wAdj += 1;
        }
        cents = wAdj * 100 + minor;
    }

    return Math.round(cents / 100) * 100;
}

/** Parse rupee amount allowing up to 2 decimal places (for admission fee wizard). */
export function parseMoneyAmount(raw) {
    const s = String(raw ?? '')
        .replace(/,/g, '')
        .trim();
    if (s === '') {
        return null;
    }
    if (!/^\d+(\.\d{1,2})?$/.test(s)) {
        return null;
    }

    return Math.round(parseFloat(s) * 100) / 100;
}

export function formatMoneyAmount(n) {
    if (n === null || n === undefined || !Number.isFinite(n)) {
        return '';
    }

    return String(Math.round(n * 100) / 100);
}

/** Whole rupees string for inputs and Alpine previews (no decimals). */
export function centsToWholeRupeesStr(c) {
    if (c === null || c === undefined || !Number.isFinite(c)) {
        return '';
    }

    return String(Math.round(c / 100));
}

/** Three-way semester tuition split (cents). Matches PHP StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents. */
export function splitSemesterTuitionThreeWayCents(cents) {
    if (!Number.isFinite(cents) || cents <= 0) {
        return null;
    }
    if (cents % 100 === 0) {
        const totalRupees = Math.floor(cents / 100);
        const k = 3;
        const base = Math.floor(totalRupees / k);
        const rem = totalRupees - base * k;
        return [0, 1, 2].map((i) => (base + (i >= k - rem ? 1 : 0)) * 100);
    }
    const base = Math.floor(cents / 3);
    const remainder = cents - base * 3;
    return [0, 1, 2].map((i) => base + (i < remainder ? 1 : 0));
}

export function lmsCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

export function lmsShowAjaxToast(message, isError = false) {
    const el = document.getElementById('lms-ajax-toast');
    if (!el) {
        // eslint-disable-next-line no-alert
        alert(message);
        return;
    }
    el.textContent = message;
    el.classList.remove('hidden', 'border-red-300', 'bg-red-50', 'text-red-800', 'border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
    if (isError) {
        el.classList.add('border-red-300', 'bg-red-50', 'text-red-800');
    } else {
        el.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
    }
    clearTimeout(lmsShowAjaxToast._timer);
    lmsShowAjaxToast._timer = setTimeout(() => {
        el.classList.add('hidden');
    }, 4200);
}

export function lmsClearFormFieldErrors(form) {
    form.querySelectorAll('.js-ajax-field-error').forEach((node) => node.remove());
    form.querySelectorAll('[data-ajax-invalid]').forEach((field) => {
        field.removeAttribute('data-ajax-invalid');
        field.classList.remove('ring-2', 'ring-red-400');
    });
}

export function lmsShowFormFieldErrors(form, errors) {
    if (!errors || typeof errors !== 'object') {
        return;
    }
    Object.entries(errors).forEach(([field, messages]) => {
        const input = form.querySelector(`[name="${field}"], [name="${field}[]"]`);
        if (!input) {
            return;
        }
        input.setAttribute('data-ajax-invalid', '1');
        input.classList.add('ring-2', 'ring-red-400');
        const note = document.createElement('p');
        note.className = 'js-ajax-field-error mt-1 text-xs font-semibold text-red-600';
        note.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        input.closest('label, .block, div')?.append(note);
    });
}

