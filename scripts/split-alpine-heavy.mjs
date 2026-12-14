import fs from 'fs';

const lines = fs.readFileSync('resources/js/app.js', 'utf8').split('\n');
const wizardStart = lines.findIndex((l) => l.includes("Alpine.data('studentWizard'"));
const opsStart = lines.findIndex((l) => l.includes("Alpine.data('studentOperationsPage'"));
const opsEnd = lines.findIndex((l, i) => i > opsStart && l.includes("Alpine.data('voidReceiptSearch'"));
const alpineInitEnd = 3921;

const heavy = [
    ...lines.slice(wizardStart, opsStart),
    ...lines.slice(opsEnd, alpineInitEnd),
];

const header = `import {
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
    centsToWholeRupeesStr,
    splitSemesterTuitionThreeWayCents,
    lmsCsrfToken,
    lmsShowAjaxToast,
    lmsClearFormFieldErrors,
    lmsShowFormFieldErrors,
} from '../lms/shared-utils.js';

export function registerHeavyAlpineComponents(Alpine) {
`;

const footer = '\n}\n';

fs.mkdirSync('resources/js/alpine', { recursive: true });
fs.writeFileSync('resources/js/alpine/register-heavy.js', header + heavy.join('\n') + footer);
console.log('Wrote register-heavy.js with', heavy.length, 'lines (excluded ops/receive modal)');
