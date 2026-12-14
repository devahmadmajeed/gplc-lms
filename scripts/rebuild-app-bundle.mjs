import fs from 'fs';

const src = fs.readFileSync('resources/js/app.js', 'utf8').split('\n');

const utilsEnd = 206;
const coreStart = 208;
const wizardStart = src.findIndex((l) => l.includes("Alpine.data('studentWizard'"));
const opsStart = src.findIndex((l) => l.includes("Alpine.data('studentOperationsPage'"));
const voidStart = src.findIndex((l) => l.includes("Alpine.data('voidReceiptSearch'"));
const alpineInitEnd = 3921;
const dateFnsStart = 3923;

const utilsBody = src.slice(3, utilsEnd);
const ajaxHelpers = src.slice(dateFnsStart, dateFnsStart + 60).filter((l) => l.startsWith('function lms'));

const sharedUtils = `${utilsBody.join('\n')}

${ajaxHelpers.join('\n')}

export {
    newUid,
    lmsRollPrefix,
    lmsRequestUrl,
    LMS_STUDENT_SEARCH_DEBOUNCE_MS,
    LMS_STUDENT_SEARCH_MIN_LENGTH,
    formatPakistanCnic,
    plcRollSummary,
    rollLabelFromRow,
    feePickerRowPrimary,
    feePickerRowOutstanding,
    feePickerRowLabel,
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
};
`;

fs.writeFileSync('resources/js/lms/shared-utils.js', sharedUtils.replace(/^function /gm, 'export function ').replace(/^const LMS_/gm, 'export const LMS_'));

const coreAlpine = [
    ...src.slice(coreStart, wizardStart),
    ...src.slice(opsStart, voidStart),
].join('\n');

const dateSection = src.slice(dateFnsStart).join('\n');
const lazyFlatpickrDateSection = dateSection
    .replace("import flatpickr from 'flatpickr';\n\n", '')
    .replace(
        'function attachLmsDatePicker(text, hidden, ymd) {',
        `let flatpickrModulePromise = null;

function loadFlatpickr() {
    if (!flatpickrModulePromise) {
        flatpickrModulePromise = import('flatpickr').then((module) => module.default);
    }

    return flatpickrModulePromise;
}

async function attachLmsDatePicker(text, hidden, ymd) {
    const flatpickr = await loadFlatpickr();`,
    );

const appJs = `import Alpine from 'alpinejs';
import {
    newUid,
    lmsRequestUrl,
    LMS_STUDENT_SEARCH_DEBOUNCE_MS,
    LMS_STUDENT_SEARCH_MIN_LENGTH,
    feePickerRowLabel,
    feePickerRowPrimary,
    feePickerRowOutstanding,
} from './lms/shared-utils.js';

const HEAVY_ALPINE_SELECTOR = [
    '[x-data*="studentWizard"]',
    '[x-data*="lmsSemesterPlacement"]',
    '[x-data*="feeUpdateForm"]',
    '[x-data*="feeReviseDiscountForm"]',
    '[x-data*="feeGenerateForm"]',
    '[x-data*="feeGenerateBulkForm"]',
    '[x-data*="voidReceiptSearch"]',
    '[x-data*="receiptsStudentPicker"]',
    '[x-data*="editFundsForm"]',
    '[x-data*="challansStudentPicker"]',
    '[x-data*="sessionalMarksheetForm"]',
    '[x-data*="lmsBatchStudentList"]',
    '[x-data*="sectionTransferPage"]',
    '[x-data*="announcementAudience"]',
].join(',');

function pageNeedsHeavyAlpine() {
    return document.querySelector(HEAVY_ALPINE_SELECTOR) !== null;
}

document.addEventListener('alpine:init', () => {
${coreAlpine}
});

${lazyFlatpickrDateSection.replace('window.Alpine = Alpine;\nAlpine.start();', '')}

async function bootLmsApp() {
    if (pageNeedsHeavyAlpine()) {
        const { registerHeavyAlpineComponents } = await import('./alpine/register-heavy.js');
        document.addEventListener('alpine:init', () => registerHeavyAlpineComponents(Alpine));
    }

    window.Alpine = Alpine;
    Alpine.start();
    scheduleLmsDateBoot();
    requestAnimationFrame(scheduleLmsDateBoot);
}

bootLmsApp();
`;

fs.writeFileSync('resources/js/app.js', appJs);
console.log('Rebuilt app.js and shared-utils.js');
