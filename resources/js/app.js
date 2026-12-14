import Alpine from 'alpinejs';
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
    Alpine.data('lmsLiveFilterForm', (liveTarget = 'lms-live-results') => ({
        debounce: null,
        pending: false,
        abortController: null,
        liveTarget: typeof liveTarget === 'string' && liveTarget !== '' ? liveTarget : 'lms-live-results',
        queueSubmit() {
            clearTimeout(this.debounce);
            this.pending = true;
            this.debounce = setTimeout(() => this.submitNow(), 300);
        },
        submitNow() {
            const form = this.$el.matches('form') ? this.$el : this.$el.closest('form');
            if (!form) {
                return;
            }
            const params = new URLSearchParams(new FormData(form));
            const action = form.getAttribute('action') || window.location.pathname;
            const query = params.toString();
            const url = query !== '' ? `${action}?${query}` : action;
            this.fetchResults(url);
        },
        async fetchResults(url) {
            const target = document.getElementById(this.liveTarget);
            if (!target) {
                window.location.href = url;
                return;
            }
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();
            this.pending = true;
            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                    signal: this.abortController.signal,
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
                this.pending = false;
            }
        },
        init() {
            this.$el.addEventListener('change', (event) => {
                const el = event.target;
                if (!(el instanceof HTMLElement)) {
                    return;
                }
                if (el.matches('[name="q"]')) {
                    return;
                }
                if (el.matches('select, input[type="radio"], input[type="date"], [data-lms-date-hidden]')) {
                    this.submitNow();
                }
            });
            const target = document.getElementById(this.liveTarget);
            if (!target || target.dataset.lmsLiveBound === '1') {
                return;
            }
            target.dataset.lmsLiveBound = '1';
            target.addEventListener('click', (event) => {
                const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
                if (!link || !target.contains(link)) {
                    return;
                }
                const nav = link.closest('nav, [role="navigation"]');
                if (!nav || !target.contains(nav)) {
                    return;
                }
                event.preventDefault();
                this.fetchResults(link.href);
            });
        },
    }));

    Alpine.data('lmsActionsDropdown', (config = {}) => ({
        menuOpen: false,
        menuStyle: {},
        menuId: config.menuId ?? newUid(),
        exclusiveGroup: config.exclusiveGroup ?? null,
        placement: config.placement ?? 'auto',
        positionMenu() {
            const trigger = this.$refs.trigger;
            const menu = this.$refs.menu;
            if (!trigger) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const menuWidth = menu?.offsetWidth > 0 ? menu.offsetWidth : 176;
            const menuHeight = menu?.offsetHeight > 0 ? menu.offsetHeight : 200;
            const gap = 6;
            const viewportPadding = 8;
            let top;
            if (this.placement === 'top') {
                top = Math.max(viewportPadding, rect.top - gap - menuHeight);
            } else if (this.placement === 'bottom') {
                top = rect.bottom + gap;
            } else {
                const spaceBelow = window.innerHeight - viewportPadding - (rect.bottom + gap);
                const spaceAbove = rect.top - gap - viewportPadding;

                if (spaceBelow >= menuHeight) {
                    top = rect.bottom + gap;
                } else if (spaceAbove >= menuHeight) {
                    top = rect.top - gap - menuHeight;
                } else {
                    top = rect.bottom + gap;
                }
            }
            top = Math.max(viewportPadding, Math.min(top, window.innerHeight - viewportPadding - menuHeight));
            let left = rect.right - menuWidth;
            left = Math.max(viewportPadding, Math.min(left, window.innerWidth - menuWidth - viewportPadding));
            this.menuStyle = {
                top: `${top}px`,
                left: `${left}px`,
            };
        },
        toggleMenu() {
            const willOpen = !this.menuOpen;
            if (willOpen && this.exclusiveGroup) {
                window.dispatchEvent(
                    new CustomEvent('lms-actions-dropdown-open', {
                        detail: { group: this.exclusiveGroup, menuId: this.menuId },
                    }),
                );
            }
            this.menuOpen = willOpen;
            if (willOpen) {
                this.$nextTick(() => this.positionMenu());
            }
        },
        closeMenu() {
            this.menuOpen = false;
        },
        init() {
            this._onExclusiveOpen = (event) => {
                const detail = event.detail ?? {};
                if (
                    this.exclusiveGroup
                    && detail.group === this.exclusiveGroup
                    && detail.menuId !== this.menuId
                ) {
                    this.menuOpen = false;
                }
            };
            this._reposition = () => {
                if (this.menuOpen) {
                    this.positionMenu();
                }
            };
            window.addEventListener('lms-actions-dropdown-open', this._onExclusiveOpen);
            window.addEventListener('scroll', this._reposition, true);
            window.addEventListener('resize', this._reposition);
        },
        destroy() {
            window.removeEventListener('lms-actions-dropdown-open', this._onExclusiveOpen);
            window.removeEventListener('scroll', this._reposition, true);
            window.removeEventListener('resize', this._reposition);
        },
    }));

    Alpine.data('studentAssignmentActionsMenu', () => ({
        menuOpen: false,
        menuStyle: {},
        positionMenu() {
            const trigger = this.$refs.trigger;
            if (!trigger) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const menuWidth = 192;
            const gap = 6;
            const estimatedHeight = 168;
            let top = rect.bottom + gap;
            let left = rect.right - menuWidth;
            if (top + estimatedHeight > window.innerHeight - 8) {
                top = Math.max(8, rect.top - gap - estimatedHeight);
            }
            left = Math.max(8, Math.min(left, window.innerWidth - menuWidth - 8));
            this.menuStyle = {
                position: 'fixed',
                top: `${top}px`,
                left: `${left}px`,
                width: `${menuWidth}px`,
                zIndex: 200,
            };
        },
        toggleMenu() {
            this.menuOpen = !this.menuOpen;
            if (this.menuOpen) {
                this.$nextTick(() => this.positionMenu());
            }
        },
        closeMenu() {
            this.menuOpen = false;
        },
        init() {
            this._reposition = () => {
                if (this.menuOpen) {
                    this.positionMenu();
                }
            };
            window.addEventListener('scroll', this._reposition, true);
            window.addEventListener('resize', this._reposition);
        },
        destroy() {
            window.removeEventListener('scroll', this._reposition, true);
            window.removeEventListener('resize', this._reposition);
        },
    }));

    Alpine.data('lmsConfirmModal', () => ({
        open: false,
        title: 'Are you sure?',
        message: '',
        confirmLabel: 'Confirm',
        variant: 'danger',
        formId: null,
        titleId: `lms-confirm-title-${newUid()}`,
        init() {
            this._onTriggerClick = (event) => {
                const trigger = event.target.closest('.js-lms-confirm-open');
                if (!trigger) {
                    return;
                }
                event.preventDefault();
                this.openRequest({
                    formId: trigger.dataset.confirmForm,
                    title: trigger.dataset.confirmTitle,
                    message: trigger.dataset.confirmMessage,
                    confirmLabel: trigger.dataset.confirmLabel,
                    variant: trigger.dataset.confirmVariant,
                });
            };
            document.addEventListener('click', this._onTriggerClick);
        },
        destroy() {
            document.removeEventListener('click', this._onTriggerClick);
        },
        openRequest(detail = {}) {
            if (!detail.formId) {
                return;
            }
            this.formId = detail.formId;
            this.title = detail.title || 'Are you sure?';
            this.message = detail.message || '';
            this.confirmLabel = detail.confirmLabel || 'Confirm';
            this.variant = detail.variant || 'danger';
            this.open = true;
        },
        confirm() {
            const form = this.formId ? document.getElementById(this.formId) : null;
            if (form) {
                form.requestSubmit();
            }
            this.close();
        },
        close() {
            this.open = false;
            this.formId = null;
        },
    }));

    Alpine.data('studentLoginAlert', () => ({
        open: true,
        timer: null,
        init() {
            this.timer = window.setTimeout(() => {
                this.open = false;
            }, 10000);
        },
        close() {
            if (this.timer !== null) {
                window.clearTimeout(this.timer);
                this.timer = null;
            }
            this.open = false;
        },
    }));

    Alpine.data('studentFeeDueAlert', () => ({
        open: true,
        timer: null,
        init() {
            this.timer = window.setTimeout(() => {
                this.open = false;
            }, 10000);
        },
    }));

    Alpine.data('studentNotificationBell', () => ({
        menuOpen: false,
        menuStyle: {},
        positionMenu() {
            const trigger = this.$refs.trigger;
            const menu = this.$refs.menu;
            if (!trigger || !menu) {
                return;
            }
            const rect = trigger.getBoundingClientRect();
            const menuWidth = 320;
            const gap = 8;
            const viewportPadding = 8;
            const menuHeight = menu.offsetHeight || 360;
            let top = rect.bottom + gap;
            let left = rect.right - menuWidth;
            if (top + menuHeight > window.innerHeight - viewportPadding) {
                top = Math.max(viewportPadding, rect.top - gap - menuHeight);
            }
            left = Math.max(
                viewportPadding,
                Math.min(left, window.innerWidth - menuWidth - viewportPadding),
            );
            this.menuStyle = {
                position: 'fixed',
                top: `${Math.round(top)}px`,
                left: `${Math.round(left)}px`,
                width: `${menuWidth}px`,
                zIndex: 250,
            };
        },
        toggleMenu() {
            this.menuOpen = !this.menuOpen;
            if (this.menuOpen) {
                this.$nextTick(() => {
                    this.positionMenu();
                    requestAnimationFrame(() => this.positionMenu());
                });
            }
        },
        closeMenu() {
            this.menuOpen = false;
        },
        init() {
            this._reposition = () => {
                if (this.menuOpen) {
                    this.positionMenu();
                }
            };
            window.addEventListener('scroll', this._reposition, true);
            window.addEventListener('resize', this._reposition);
        },
        destroy() {
            window.removeEventListener('scroll', this._reposition, true);
            window.removeEventListener('resize', this._reposition);
        },
    }));

    Alpine.data('studentOperationsPage', (initial = {}) => ({
        searchUrl: String(initial.searchUrl ?? ''),
        operationsUrl: String(initial.operationsUrl ?? ''),
        selectedStudentId: initial.selectedStudentId ?? null,
        initialQ: String(initial.initialQ ?? ''),
        q: String(initial.initialQ ?? ''),
        students: [],
        pickerOpen: false,
        searchLoading: false,
        searchError: '',
        debounce: null,
        fetchAbort: null,
        init() {
            const qq = (this.q || '').trim();
            if (qq.length >= 2 && !this.selectedStudentId) {
                this.pickerOpen = true;
                this.fetchStudents();
            }
        },
        rowPrimary(row) {
            return feePickerRowPrimary(row);
        },
        rowOutstanding(row) {
            return feePickerRowOutstanding(row);
        },
        onSearchInput() {
            if (this.selectedStudentId && this.q !== this.initialQ) {
                this.selectedStudentId = null;
            }
            this.queueSearch();
        },
        onSearchFocus() {
            const qq = (this.q || '').trim();
            if (qq === '') {
                return;
            }
            this.pickerOpen = true;
            if (this.students.length === 0 && !this.searchLoading) {
                this.fetchStudents();
            }
        },
        closePicker() {
            this.pickerOpen = false;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];
                this.searchLoading = false;
                this.searchError = '';
                this.pickerOpen = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.pickerOpen = true;
            this.debounce = setTimeout(() => this.fetchStudents(), LMS_STUDENT_SEARCH_DEBOUNCE_MS);
        },
        async fetchStudents() {
            if (!this.searchUrl) {
                this.searchError = 'Search is not configured. Refresh the page and try again.';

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
            this.searchLoading = true;
            this.searchError = '';
            try {
                const url = lmsRequestUrl(this.searchUrl);
                if (!url) {
                    this.searchError = 'Search is not configured. Refresh the page and try again.';

                    return;
                }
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
                if (!r.ok) {
                    this.students = [];
                    this.searchError = 'Search failed. Sign in again or refresh the page.';

                    return;
                }
                this.students = await r.json();
            } catch (e) {
                if (e?.name !== 'AbortError') {
                    this.students = [];
                    this.searchError = 'Search failed. Check your connection and try again.';
                }
            } finally {
                if (!signal.aborted) {
                    this.searchLoading = false;
                    this.fetchAbort = null;
                }
            }
        },
        pick(row) {
            if (!row?.student_id) {
                return;
            }
            const url = lmsRequestUrl(this.operationsUrl);
            if (!url) {
                return;
            }
            url.searchParams.set('student_id', String(row.student_id));
            window.location.href = url.toString();
        },
        clearStudent() {
            const url = lmsRequestUrl(this.operationsUrl);
            window.location.href = url ? url.toString() : this.operationsUrl;
        },
    }));

    Alpine.data('receiveFeesModal', (initial = {}) => ({
        dueFormUrl: String(initial.dueFormUrl ?? ''),
        studentsUrl: String(initial.studentsUrl ?? ''),
        open: false,
        loading: false,
        studentId: null,
        studentName: '',
        errorMessage: '',
        q: '',
        students: [],
        pickerOpen: false,
        searchLoading: false,
        debounce: null,
        fetchAbort: null,
        init() {
            this.$watch('open', (value) => {
                document.body.classList.toggle('overflow-hidden', value);
            });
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
        async openFor(detail = {}) {
            this.errorMessage = '';
            this.open = true;
            this.q = '';
            this.students = [];
            this.pickerOpen = false;
            if (this.$refs.modalBody) {
                this.$refs.modalBody.innerHTML = '';
            }

            const studentId = detail?.studentId;
            if (studentId) {
                await this.loadDueForm(studentId, String(detail?.studentName ?? ''));
            } else {
                this.studentId = null;
                this.studentName = '';
                this.loading = false;
                this.pickerOpen = true;
            }
        },
        onSearchInput() {
            if (this.studentName && this.q !== this.studentName) {
                this.studentId = null;
                this.studentName = '';
                if (this.$refs.modalBody) {
                    this.$refs.modalBody.innerHTML = '';
                }
            }
            this.queueSearch();
        },
        onSearchFocus() {
            const qq = (this.q || '').trim();
            if (qq === '') {
                return;
            }
            this.pickerOpen = true;
            if (this.students.length === 0 && !this.searchLoading) {
                this.fetchStudents();
            }
        },
        closePicker() {
            this.pickerOpen = false;
        },
        queueSearch() {
            clearTimeout(this.debounce);
            const qq = (this.q || '').trim();
            if (qq === '' || qq.length < 2) {
                this.students = [];
                this.searchLoading = false;
                this.pickerOpen = false;
                if (this.fetchAbort) {
                    this.fetchAbort.abort();
                    this.fetchAbort = null;
                }

                return;
            }
            this.pickerOpen = true;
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
            this.searchLoading = true;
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
                    this.searchLoading = false;
                    this.fetchAbort = null;
                }
            }
        },
        async pick(row) {
            if (!row?.student_id) {
                return;
            }
            this.q = feePickerRowPrimary(row, { includeSection: false });
            this.students = [];
            this.pickerOpen = false;
            await this.loadDueForm(row.student_id, row.full_name ?? '');
        },
        async loadDueForm(studentId, studentName = '') {
            if (!studentId || !this.dueFormUrl) {
                return;
            }
            this.studentId = studentId;
            this.studentName = String(studentName);
            this.errorMessage = '';
            this.loading = true;
            if (this.$refs.modalBody) {
                this.$refs.modalBody.innerHTML = '';
            }
            try {
                const url = this.dueFormUrl.replace('__ID__', String(studentId));
                const r = await fetch(url, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                if (!r.ok) {
                    throw new Error('Could not load fee lines.');
                }
                const html = await r.text();
                if (this.$refs.modalBody) {
                    this.$refs.modalBody.innerHTML = html;
                    if (typeof Alpine !== 'undefined' && Alpine.initTree) {
                        Alpine.initTree(this.$refs.modalBody);
                    }
                }
            } catch (e) {
                this.errorMessage = 'Could not load fee lines for this student. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        close() {
            this.open = false;
            this.loading = false;
            this.searchLoading = false;
            this.studentId = null;
            this.studentName = '';
            this.errorMessage = '';
            this.q = '';
            this.students = [];
            this.pickerOpen = false;
            if (this.fetchAbort) {
                this.fetchAbort.abort();
                this.fetchAbort = null;
            }
            if (this.$refs.modalBody) {
                this.$refs.modalBody.innerHTML = '';
            }
        },
    }));

});

function lmsCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function lmsShowAjaxToast(message, isError = false) {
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

function lmsClearFormFieldErrors(form) {
    form.querySelectorAll('.js-ajax-field-error').forEach((node) => node.remove());
    form.querySelectorAll('[data-ajax-invalid]').forEach((field) => {
        field.removeAttribute('data-ajax-invalid');
        field.classList.remove('ring-2', 'ring-red-400');
    });
}

function lmsShowFormFieldErrors(form, errors) {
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

function lmsFormMethod(form) {
    const override = form.querySelector('input[name="_method"]')?.value;
    if (override) {
        return String(override).toUpperCase();
    }
    return (form.getAttribute('method') || 'POST').toUpperCase();
}

function lmsApplyAjaxResponse(form, data) {
    if (data.title) {
        const card = form.closest('details, .js-module-wrap, .js-topic-card, [id^="module-wrap-"]');
        card?.querySelector('.js-material-title, .js-module-summary, .js-topic-title')?.replaceChildren(document.createTextNode(data.title));
        const topicSummary = form.closest('details')?.querySelector('summary span');
        if (topicSummary && form.querySelector('input[name="title"]') && !form.closest('.js-module-wrap') && !form.closest('.js-topic-card')) {
            topicSummary.textContent = data.title;
        }
    }
    if (data.attachments_html) {
        const wrap = form.closest('details')?.querySelector('.js-material-attachments');
        if (wrap) {
            const deleteForm = wrap.querySelector('form[data-no-reload]');
            wrap.innerHTML = data.attachments_html;
            if (deleteForm) {
                wrap.append(deleteForm);
            }
        }
    }
    if (data.updated_label) {
        form.closest('details')?.querySelector('.js-material-updated')?.replaceChildren(document.createTextNode(data.updated_label));
    }
    if (data.module_count !== undefined) {
        const topicCard = form.closest('.js-topic-card') ?? form.closest('[data-topic-modules]')?.closest('.js-topic-card');
        const badge = topicCard?.querySelector('.js-topic-module-count');
        if (badge) {
            const n = Number(data.module_count);
            badge.textContent = `${n} ${n === 1 ? 'module' : 'modules'}`;
        }
    }
    if (data.week_count !== undefined) {
        const weekList = form.closest('[data-week-list]');
        const weekDetails = weekList?.closest('details') ?? form.closest('details');
        const badge = weekDetails?.querySelector('.js-week-count');
        if (badge) {
            const n = Number(data.week_count);
            badge.textContent = `${n} ${n === 1 ? 'topic' : 'topics'}`;
        }
    }
    if (data.replace && data.html) {
        const target = document.querySelector(data.replace);
        if (target) {
            target.outerHTML = data.html;
        }
    } else if (data.html && form.dataset.ajaxInsert) {
        const container = document.querySelector(form.dataset.ajaxInsert);
        if (container) {
            container.insertAdjacentHTML('beforeend', data.html);
            const emptySel = form.dataset.ajaxEmptyHide;
            if (emptySel) {
                document.querySelectorAll(emptySel).forEach((node) => node.remove());
            }
        }
    }
    const status = form.querySelector('.js-ajax-form-status');
    if (status) {
        status.textContent = data.message || 'Saved';
        status.classList.remove('hidden');
        setTimeout(() => status.classList.add('hidden'), 3500);
    }
}

async function lmsSubmitNoReloadForm(form) {
    const confirmMsg = form.dataset.confirm;
    if (confirmMsg && !window.confirm(confirmMsg)) {
        return;
    }

    const submitBtn = form.querySelector('button[type="submit"]:not([form])');
    const prevLabel = submitBtn?.textContent ?? '';
    if (submitBtn) {
        submitBtn.disabled = true;
        if (submitBtn.dataset.ajaxLoadingLabel) {
            submitBtn.textContent = submitBtn.dataset.ajaxLoadingLabel;
        }
    }

    lmsClearFormFieldErrors(form);
    lmsSanitizeFormUploads(form);

    const body = new FormData(form);
    const method = lmsFormMethod(form);
    if (method !== 'GET' && method !== 'POST') {
        body.append('_method', method);
    }

    try {
        const response = await fetch(form.action, {
            method: method === 'GET' ? 'GET' : 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': lmsCsrfToken(),
            },
            body: method === 'GET' ? null : body,
            credentials: 'same-origin',
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 422) {
                lmsShowFormFieldErrors(form, data.errors);
                lmsShowAjaxToast(data.message || 'Please fix the highlighted fields.', true);
            } else {
                lmsShowAjaxToast(data.message || 'Could not save. Please try again.', true);
            }
            return;
        }

        if (data.status !== 'ok') {
            lmsShowAjaxToast(data.message || 'Could not save. Please try again.', true);
            return;
        }

        if (form.dataset.ajaxRemove) {
            document.querySelector(form.dataset.ajaxRemove)?.remove();
        } else {
            lmsApplyAjaxResponse(form, data);
            if (form.dataset.ajaxReset !== 'false') {
                form.reset();
                form.querySelectorAll('input[type="file"]').forEach((input) => {
                    input.value = '';
                });
            } else {
                form.querySelectorAll('input[type="file"]').forEach((input) => {
                    input.value = '';
                });
            }
        }

        lmsShowAjaxToast(data.message || 'Saved successfully.');
    } catch {
        lmsShowAjaxToast('Network error — check your connection and try again.', true);
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = prevLabel;
        }
    }
}

/**
 * Hostinger/LiteSpeed ModSecurity often 403s multipart uploads when the
 * original filename contains apostrophes/quotes (e.g. Occupiers' Liability.docx).
 * Rename before the browser sends Content-Disposition so the WAF never sees them.
 */
function lmsSanitizeUploadFilename(name) {
    const trimmed = String(name || '').trim();
    if (trimmed === '') {
        return 'upload';
    }

    const lastDot = trimmed.lastIndexOf('.');
    const base = lastDot > 0 ? trimmed.slice(0, lastDot) : trimmed;
    const ext = lastDot > 0 ? trimmed.slice(lastDot) : '';

    const safeBase = base
        .replace(/[''`´ʼʹʻ′″‘’“”"]/gu, '')
        .replace(/[<>:/\\|?*\x00-\x1f]/g, '_')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/^\.+/, '') || 'upload';

    const safeExt = ext.replace(/[^\w.]/g, '');

    return safeBase + safeExt;
}

function lmsSanitizeFileInput(input) {
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files?.length) {
        return;
    }

    if (typeof DataTransfer === 'undefined') {
        return;
    }

    const dt = new DataTransfer();
    let changed = false;

    Array.from(input.files).forEach((file) => {
        const safeName = lmsSanitizeUploadFilename(file.name);
        if (safeName !== file.name) {
            changed = true;
            dt.items.add(new File([file], safeName, { type: file.type, lastModified: file.lastModified }));
        } else {
            dt.items.add(file);
        }
    });

    if (changed) {
        input.files = dt.files;
    }
}

function lmsSanitizeFormUploads(form) {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    form.querySelectorAll('input[type="file"]').forEach(lmsSanitizeFileInput);
}

function lmsSanitizeUploadFile(file) {
    if (!(file instanceof File)) {
        return file;
    }
    const safeName = lmsSanitizeUploadFilename(file.name);
    if (safeName === file.name) {
        return file;
    }

    return new File([file], safeName, { type: file.type, lastModified: file.lastModified });
}

window.lmsSanitizeUploadFilename = lmsSanitizeUploadFilename;
window.lmsSanitizeFormUploads = lmsSanitizeFormUploads;
window.lmsSanitizeUploadFile = lmsSanitizeUploadFile;

// Capture phase: rewrite filenames before any submit handler / native POST.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.querySelector('input[type="file"]')) {
        return;
    }
    lmsSanitizeFormUploads(form);
}, true);

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-no-reload]');
    if (!form) {
        return;
    }
    event.preventDefault();
    lmsSubmitNoReloadForm(form);
});

function initMobileNavDrawer() {
    const drawer = document.getElementById('lms-drawer');
    const sidebar = document.querySelector('.lms-sidebar');
    const backdrop = document.querySelector('.lms-drawer-backdrop');
    const toggleBtn = document.querySelector('.lms-drawer-toggle');
    const toggleLabel = document.querySelector('.lms-drawer-toggle-label');
    const closeBtn = document.querySelector('.lms-drawer-close');

    if (!drawer || !sidebar) {
        return;
    }

    const isMobile = () => window.matchMedia('(max-width: 1023px)').matches;

    const setOpen = (open) => {
        if (!isMobile()) {
            drawer.checked = false;
            sidebar.classList.remove('lms-sidebar-open');
            sidebar.setAttribute('aria-hidden', 'false');
            backdrop?.classList.remove('is-visible');
            document.body.classList.remove('lms-drawer-open');
            toggleBtn?.setAttribute('aria-expanded', 'false');
            if (toggleLabel) {
                toggleLabel.textContent = 'Menu';
            }
            return;
        }

        drawer.checked = open;
        sidebar.classList.toggle('lms-sidebar-open', open);
        sidebar.setAttribute('aria-hidden', open ? 'false' : 'true');
        backdrop?.classList.toggle('is-visible', open);
        document.body.classList.toggle('lms-drawer-open', open);
        toggleBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (toggleLabel) {
            toggleLabel.textContent = open ? 'Close' : 'Menu';
        }
    };

    const toggle = () => setOpen(!drawer.checked);

    toggleBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        toggle();
    });

    closeBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        setOpen(false);
    });

    backdrop?.addEventListener('click', () => setOpen(false));

    document.querySelectorAll('.lms-sidebar a[href]').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                setOpen(false);
            }
        });
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            setOpen(false);
        }
    });

    setOpen(false);
}

document.addEventListener('DOMContentLoaded', initMobileNavDrawer);

const LMS_DATE_PLACEHOLDER = String(window.lmsDateInputPlaceholder ?? '12-08-2026');
const LMS_DATE_MONTHS = {
    january: 1,
    february: 2,
    march: 3,
    april: 4,
    may: 5,
    june: 6,
    july: 7,
    august: 8,
    september: 9,
    october: 10,
    november: 11,
    december: 12,
};

function ymdToDisplay(ymd) {
    const dt = parseYmdToLocalDate(ymd);
    if (!dt) {
        return '';
    }
    const day = String(dt.getDate());
    const month = Object.keys(LMS_DATE_MONTHS).find((name) => LMS_DATE_MONTHS[name] === dt.getMonth() + 1) ?? '';
    if (!month) {
        return '';
    }
    const label = month.charAt(0).toUpperCase() + month.slice(1);

    return `${day} ${label} ${dt.getFullYear()}`;
}

function formatLmsDateDigits(digits) {
    const d = String(digits ?? '').replace(/\D/g, '').slice(0, 8);
    if (d.length <= 2) {
        return d;
    }
    if (d.length <= 4) {
        return `${d.slice(0, 2)}-${d.slice(2)}`;
    }

    return `${d.slice(0, 2)}-${d.slice(2, 4)}-${d.slice(4)}`;
}

function isDigitStyleDateEntry(value) {
    const trimmed = String(value ?? '').trim();
    if (trimmed === '') {
        return true;
    }

    return !/[A-Za-z]/.test(trimmed);
}

function lmsDateCaretAfterDigits(formatted, digitCount) {
    if (digitCount <= 0) {
        return 0;
    }
    let seen = 0;
    for (let i = 0; i < formatted.length; i += 1) {
        if (/\d/.test(formatted[i])) {
            seen += 1;
        }
        if (seen >= digitCount) {
            return i + 1;
        }
    }

    return formatted.length;
}

function handleLmsDateInput(text) {
    if (!(text instanceof HTMLInputElement) || !isDigitStyleDateEntry(text.value)) {
        return;
    }

    const digitsBefore = String(text.value ?? '')
        .slice(0, text.selectionStart ?? text.value.length)
        .replace(/\D/g, '').length;
    const digits = String(text.value ?? '').replace(/\D/g, '').slice(0, 8);
    const formatted = formatLmsDateDigits(digits);
    if (text.value === formatted) {
        return;
    }

    text.value = formatted;
    const pos = lmsDateCaretAfterDigits(formatted, digitsBefore);
    text.setSelectionRange(pos, pos);
    text.setCustomValidity('');
}

function displayToYmd(display) {
    const s = String(display ?? '').trim();
    if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
        return s;
    }

    if (/^\d{8}$/.test(s)) {
        const day = Number.parseInt(s.slice(0, 2), 10);
        const month = Number.parseInt(s.slice(2, 4), 10);
        const year = Number.parseInt(s.slice(4, 8), 10);
        if (month < 1 || month > 12 || day < 1 || day > 31) {
            return '';
        }
        const dt = new Date(year, month - 1, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) {
            return '';
        }

        return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    const parts = s.match(/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/);
    if (parts) {
        const day = Number.parseInt(parts[1], 10);
        const month = Number.parseInt(parts[2], 10);
        const year = Number.parseInt(parts[3], 10);
        if (month < 1 || month > 12 || day < 1 || day > 31) {
            return '';
        }
        const dt = new Date(year, month - 1, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) {
            return '';
        }

        return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    const named = s.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
    if (named) {
        const day = Number.parseInt(named[1], 10);
        const month = LMS_DATE_MONTHS[named[2].toLowerCase()] ?? 0;
        const year = Number.parseInt(named[3], 10);
        if (month < 1 || day < 1 || day > 31) {
            return '';
        }
        const dt = new Date(year, month - 1, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) {
            return '';
        }

        return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    return '';
}

function dateToYmd(date) {
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
        return '';
    }

    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function todayYmd() {
    return dateToYmd(new Date());
}

function nowDateTimeLocalValue() {
    const now = new Date();

    return `${todayYmd()}T${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
}

function shouldDefaultLmsDateToToday(input) {
    if (!(input instanceof HTMLInputElement) || input.type !== 'date') {
        return false;
    }
    if (input.dataset.lmsDateNoDefault === '1' || input.dataset.lmsNoDefault === '1') {
        return false;
    }
    if (input.disabled || input.readOnly) {
        return false;
    }
    if (String(input.value ?? '').trim() !== '') {
        return false;
    }
    const name = String(input.name ?? '');
    if (/date_of_birth|^dob$/i.test(name)) {
        return false;
    }

    return true;
}

function parseYmdToLocalDate(ymd) {
    const m = String(ymd ?? '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!m) {
        return null;
    }
    const year = Number.parseInt(m[1], 10);
    const month = Number.parseInt(m[2], 10);
    const day = Number.parseInt(m[3], 10);
    const dt = new Date(year, month - 1, day);
    if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) {
        return null;
    }

    return dt;
}

function resolveLmsDateYmd(input) {
    let ymd = String(input.value ?? '').trim();
    if (!ymd && shouldDefaultLmsDateToToday(input)) {
        ymd = todayYmd();
    }

    return ymd;
}

function syncLmsDateFieldDisplay(text, hidden, ymd) {
    const resolved = ymd || resolveLmsDateYmd(hidden);
    hidden.value = resolved;
    text.value = resolved ? ymdToDisplay(resolved) : '';
    const fp = text._flatpickr;
    if (fp && resolved) {
        fp.setDate(resolved, false, 'Y-m-d');
    }
}

function lmsDateHiddenForVisible(text) {
    const next = text.nextElementSibling;

    return next instanceof HTMLInputElement && next.dataset.lmsDateHidden === '1' ? next : null;
}

function syncLmsDateVisibleToHidden(text) {
    const hidden = lmsDateHiddenForVisible(text);
    if (!hidden) {
        return true;
    }

    const fp = text._flatpickr;
    if (fp && fp.selectedDates.length > 0) {
        hidden.value = dateToYmd(fp.selectedDates[0]);
        text.setCustomValidity('');

        return true;
    }

    const trimmed = text.value.trim();
    if (trimmed === '') {
        hidden.value = '';
        text.setCustomValidity('');

        return true;
    }
    const ymd = displayToYmd(trimmed);
    if (!ymd) {
        text.setCustomValidity(`Enter date as ${LMS_DATE_PLACEHOLDER}`);

        return false;
    }
    hidden.value = ymd;
    text.value = ymdToDisplay(ymd);
    if (fp) {
        fp.setDate(ymd, false, 'Y-m-d');
    }
    text.setCustomValidity('');

    return true;
}

let flatpickrModulePromise = null;

function loadFlatpickr() {
    if (!flatpickrModulePromise) {
        flatpickrModulePromise = import('flatpickr').then((module) => module.default);
    }

    return flatpickrModulePromise;
}

async function attachLmsDatePicker(text, hidden, ymd) {
    const flatpickr = await loadFlatpickr();
    const parsed = parseYmdToLocalDate(ymd);
    const options = {
        dateFormat: 'd F Y',
        allowInput: true,
        clickOpens: true,
        disableMobile: true,
        locale: { firstDayOfWeek: 1 },
        defaultDate: parsed ?? undefined,
        parseDate: (datestr) => {
            const ymdParsed = displayToYmd(datestr);
            return ymdParsed ? parseYmdToLocalDate(ymdParsed) : undefined;
        },
        onChange: () => syncLmsDateVisibleToHidden(text),
        onClose: () => syncLmsDateVisibleToHidden(text),
        onReady: () => syncLmsDateFieldDisplay(text, hidden, ymd),
    };
    if (hidden.min) {
        options.minDate = hidden.min;
    }
    if (hidden.max) {
        options.maxDate = hidden.max;
    }

    flatpickr(text, options);
}

function enhanceLmsDateInput(orig) {
    if (!(orig instanceof HTMLInputElement) || orig.type !== 'date' || orig.dataset.lmsDateEnhanced === '1') {
        return;
    }
    const ymd = resolveLmsDateYmd(orig);
    orig.dataset.lmsDateEnhanced = '1';

    const wrap = document.createElement('div');
    wrap.className = 'relative lms-date-field';

    const text = document.createElement('input');
    text.type = 'text';
    text.inputMode = 'text';
    text.autocomplete = 'off';
    text.placeholder = LMS_DATE_PLACEHOLDER;
    text.className = `${orig.className} lms-date-visible`.trim();
    text.value = ymdToDisplay(ymd);
    text.dataset.lmsDateVisible = '1';
    if (orig.required) {
        text.required = true;
    }
    if (orig.disabled) {
        text.disabled = true;
    }
    if (orig.id) {
        text.id = orig.id;
        orig.removeAttribute('id');
    }
    if (orig.getAttribute('aria-label')) {
        text.setAttribute('aria-label', orig.getAttribute('aria-label'));
        orig.removeAttribute('aria-label');
    }

    orig.type = 'hidden';
    orig.dataset.lmsDateHidden = '1';
    orig.className = 'lms-date-hidden sr-only';
    orig.required = false;
    orig.tabIndex = -1;
    orig.value = ymd;

    text.addEventListener('input', () => handleLmsDateInput(text));
    text.addEventListener('blur', () => syncLmsDateVisibleToHidden(text));

    const parent = orig.parentNode;
    parent?.insertBefore(wrap, orig);
    wrap.appendChild(text);
    wrap.appendChild(orig);

    attachLmsDatePicker(text, orig, ymd);
}

function initLmsDateTimeLocalDefaults(root = document) {
    root.querySelectorAll('input[type="datetime-local"]').forEach((input) => {
        if (!(input instanceof HTMLInputElement)) {
            return;
        }
        if (input.dataset.lmsDateNoDefault === '1' || input.dataset.lmsNoDefault === '1') {
            return;
        }
        if (input.disabled || input.readOnly) {
            return;
        }
        if (String(input.value ?? '').trim() !== '') {
            return;
        }
        input.value = nowDateTimeLocalValue();
    });
}

function initLmsDateInputs(root = document) {
    root.querySelectorAll('input[type="date"]:not([data-lms-date-enhanced])').forEach(enhanceLmsDateInput);
}

function initLmsDateForms(root = document) {
    root.querySelectorAll('form').forEach((form) => {
        if (form.dataset.lmsDateForm === '1') {
            return;
        }
        form.dataset.lmsDateForm = '1';
        form.addEventListener('submit', (event) => {
            let ok = true;
            form.querySelectorAll('[data-lms-date-visible]').forEach((text) => {
                if (!syncLmsDateVisibleToHidden(text)) {
                    ok = false;
                }
            });
            if (!ok) {
                event.preventDefault();
                const firstInvalid = form.querySelector('[data-lms-date-visible]:invalid');
                firstInvalid?.reportValidity();
            }
        });
    });
}

function sanitizeWholeMoneyInput(el) {
    if (!(el instanceof HTMLInputElement)) {
        return;
    }
    const raw = el.value.replace(/,/g, '').trim();
    if (raw === '') {
        return;
    }
    if (!/^\d+(\.\d*)?$/.test(raw)) {
        el.value = raw.replace(/[^\d]/g, '');

        return;
    }
    if (raw.includes('.')) {
        el.value = raw.split('.')[0];
    }
}

function isNumericValueInput(el) {
    if (!(el instanceof HTMLInputElement)) {
        return false;
    }
    if (el.type === 'number') {
        return true;
    }
    if (
        el.classList.contains('lms-no-number-spinner')
        || el.classList.contains('lms-money-input')
        || el.classList.contains('lms-mark-input')
    ) {
        return true;
    }
    if (el.dataset.lmsDecimalMark === '1') {
        return true;
    }
    const inputmode = el.getAttribute('inputmode');
    if (inputmode === 'decimal' || inputmode === 'numeric') {
        return true;
    }

    return false;
}

function numericInputFromEvent(evt) {
    if (isNumericValueInput(evt.target)) {
        return evt.target;
    }
    if (evt.type !== 'keydown' && isNumericValueInput(document.activeElement)) {
        return document.activeElement;
    }

    return null;
}

function scrollWheelPastNumberField(evt) {
    const deltaX = evt.deltaX || 0;
    const deltaY = evt.deltaY || 0;
    if (deltaX === 0 && deltaY === 0) {
        return;
    }

    let node = evt.target instanceof Element ? evt.target.parentElement : null;
    while (node && node !== document.documentElement) {
        const style = window.getComputedStyle(node);
        const canScrollY = /(auto|scroll|overlay)/.test(style.overflowY) && node.scrollHeight > node.clientHeight + 1;
        const canScrollX = /(auto|scroll|overlay)/.test(style.overflowX) && node.scrollWidth > node.clientWidth + 1;
        if ((canScrollY && deltaY !== 0) || (canScrollX && deltaX !== 0)) {
            node.scrollBy({ left: deltaX, top: deltaY });

            return;
        }
        node = node.parentElement;
    }

    window.scrollBy({ left: deltaX, top: deltaY });
}

function blockNumericInputStep(evt) {
    const el = numericInputFromEvent(evt);
    if (!el) {
        return;
    }
    if (evt.type === 'keydown') {
        if (evt.key !== 'ArrowUp' && evt.key !== 'ArrowDown') {
            return;
        }
        evt.preventDefault();

        return;
    }
    if (evt.type !== 'wheel') {
        return;
    }
    evt.preventDefault();
    scrollWheelPastNumberField(evt);
}

document.addEventListener('keydown', blockNumericInputStep, true);
document.addEventListener('wheel', blockNumericInputStep, { capture: true, passive: false });

function initWholeMoneyInputs(root = document) {
    root.querySelectorAll('input[type="number"], input[type="text"]').forEach((el) => {
        if (!(el instanceof HTMLInputElement)) {
            return;
        }
        const name = el.name || '';
        const step = el.getAttribute('step');
        if (el.classList.contains('lms-mark-input') || el.dataset.lmsDecimalMark === '1') {
            return;
        }
        const isMoneyField =
            el.classList.contains('lms-money-input') ||
            (step === '1' && !/marks/i.test(name)) ||
            /amount|tuition|fee|installment|discount|concession|fund|pay\./i.test(name);
        if (!isMoneyField) {
            return;
        }
        if (el.dataset.lmsWholeMoney === '1') {
            return;
        }
        el.dataset.lmsWholeMoney = '1';
        el.addEventListener('input', () => sanitizeWholeMoneyInput(el));
        el.addEventListener('blur', () => sanitizeWholeMoneyInput(el));
        sanitizeWholeMoneyInput(el);
    });
}

function bootLmsDateInputs() {
    initLmsDateInputs();
    initLmsDateForms();
    initWholeMoneyInputs();
}

function scheduleLmsDateBoot() {
    bootLmsDateInputs();
    initLmsDateTimeLocalDefaults();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scheduleLmsDateBoot);
} else {
    scheduleLmsDateBoot();
}

const lmsDateObserver = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
        mutation.addedNodes.forEach((node) => {
            if (node instanceof HTMLElement) {
                scheduleLmsDateBoot();
                initWholeMoneyInputs(node);
                if (node.matches?.('input[type="date"]')) {
                    enhanceLmsDateInput(node);
                }
                if (node.matches?.('input[type="datetime-local"]')) {
                    initLmsDateTimeLocalDefaults(node.parentElement ?? document);
                }
            }
        });
    });
});
lmsDateObserver.observe(document.documentElement, { childList: true, subtree: true });


scheduleLmsDateBoot();
requestAnimationFrame(scheduleLmsDateBoot);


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
