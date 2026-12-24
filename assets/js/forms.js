/*
 * Form helper for every page (admin, login and website).
 *
 * 1. Bootstrap validation: the browser's own bubbles are switched off and the HTML rules on the fields
 *    (required, type=email, min/max, minlength/maxlength, pattern) are shown Bootstrap style: red border
 *    plus a message under the field. The server still validates everything; this only saves a round trip.
 * 2. Please wait: after a valid submit, the form's submit buttons are disabled (common class .is-waiting)
 *    and the clicked one shows a spinner with "Please wait...". This stops double submits.
 *
 * Opt-outs / options:
 *   <form data-no-validate>          skip the front-end checks (server checks only)
 *   <form data-no-wait> / <button data-no-wait>   do not lock the buttons
 *   <button formnovalidate>          submit without the front-end checks (e.g. "Save draft")
 *   <button data-wait="Uploading..."> custom waiting text
 *   <input data-pattern-message="..."> custom message for a pattern
 *   <textarea data-required>          required rich-text editor (set by app.js for required editors)
 *   <form data-confirm="Sure?">       confirm after the checks pass
 *   window.spmWait(button, true|false)  same waiting look for AJAX buttons
 */
(function () {
    'use strict';
    const L = Object.assign({
        wait: 'Please wait...', required: 'This field is required.', choose: 'Please select an option.', file: 'Please choose a file.',
        email: 'Enter a valid email address.', url: 'Enter a valid link (https://...).', number: 'Enter a valid number.',
        min: 'Must be at least :min.', max: 'Must not be more than :max.', minlength: 'Enter at least :min characters.',
        maxlength: 'Enter no more than :max characters.', pattern: 'The format is not valid.', mobile: 'Enter a valid mobile number.',
        fix: 'Please correct the highlighted fields.',
    }, window.SPM_FORM || {});
    const $ = window.jQuery;
    const SKIP_TYPES = ['button', 'submit', 'reset', 'hidden', 'fieldset', 'output', 'object', 'image'];

    // ---------- validation ----------
    function anchorOf(el) {
        if (el.classList.contains('select2-hidden-accessible') && el.nextElementSibling?.classList.contains('select2-container')) return el.nextElementSibling;
        if (el.matches('textarea') && el.nextElementSibling?.classList.contains('ck-editor')) return el.nextElementSibling;
        if (el.matches('.form-check-input')) return el.closest('.form-check') || el;
        return el.closest('.input-group, .dp-group, .dp-wrap') || el;
    }
    const visible = node => node.getClientRects().length > 0;

    const isField = el => el.matches('input, select, textarea') && !SKIP_TYPES.includes(el.type);
    function checkable(el) {
        if (el.disabled || el.closest('[data-no-validate]')) return false;
        // a field in a hidden pane / closed tab is left to the server
        return visible(anchorOf(el));
    }

    function messageFor(el) {
        const v = el.validity;
        if (el.matches('textarea[data-required]') && !richText(el)) return L.required;
        if (v.valueMissing) return el.type === 'file' ? L.file : (el.tagName === 'SELECT' || el.type === 'radio' || el.type === 'checkbox' ? L.choose : L.required);
        if (v.typeMismatch) return el.type === 'email' ? L.email : (el.type === 'url' ? L.url : L.pattern);
        if (v.badInput || v.stepMismatch) return L.number;
        if (v.rangeUnderflow) return L.min.replace(':min', el.min);
        if (v.rangeOverflow) return L.max.replace(':max', el.max);
        if (v.tooShort) return L.minlength.replace(':min', el.minLength);
        if (v.tooLong) return L.maxlength.replace(':max', el.maxLength);
        if (v.patternMismatch) return el.dataset.patternMessage || (el.type === 'tel' ? L.mobile : (el.title || L.pattern));
        return el.validationMessage || L.pattern;
    }
    const richText = el => el.value.replace(/<[^>]*>|&nbsp;/g, '').trim() !== '';
    const isValid = el => el.validity.valid && !(el.matches('textarea[data-required]') && !richText(el));

    function feedbackOf(el, create) {
        const a = anchorOf(el);
        let fb = a.nextElementSibling;
        if (fb && fb.hasAttribute('data-js-feedback')) return fb;
        if (!create) return null;
        fb = document.createElement('div');
        fb.className = 'invalid-feedback d-block';
        fb.setAttribute('data-js-feedback', '');
        a.after(fb);
        return fb;
    }

    /** Check one field and show / clear its message. Returns true when it is fine. */
    function validateField(el) {
        if (!isField(el)) return true; // buttons etc.
        if (!checkable(el)) { if (el.classList.contains('is-invalid') || feedbackOf(el, false)) setState(el, true); return true; }
        const ok = isValid(el);
        setState(el, ok, ok ? '' : messageFor(el));
        return ok;
    }

    function setState(el, ok, message) {
        // radios: one message for the whole group, under the last one
        const group = el.type === 'radio' && el.name && el.form ? [...el.form.querySelectorAll(`input[type=radio][name="${CSS.escape(el.name)}"]`)] : [el];
        group.forEach(r => r.classList.toggle('is-invalid', !ok));
        const target = group[group.length - 1];
        const a = anchorOf(target);
        if (a !== target && a.matches('.select2-container, .ck-editor')) a.classList.toggle('is-invalid', !ok);
        // the server's own message under this field is out of date once the field is checked again
        a.parentElement?.querySelectorAll(':scope > .invalid-feedback:not([data-js-feedback])').forEach(s => s.classList.add('d-none'));
        const fb = feedbackOf(target, !ok);
        if (fb) { if (ok) fb.remove(); else fb.textContent = message; }
    }

    function validateForm(form) {
        const bad = [];
        const seen = new Set();
        [...form.elements].forEach(el => {
            if (el.type === 'radio') { if (seen.has(el.name)) return; seen.add(el.name); }
            if (!validateField(el)) bad.push(el);
        });
        return bad;
    }

    function focusField(el) {
        const a = anchorOf(el);
        a.scrollIntoView({ block: 'center', behavior: 'smooth' });
        setTimeout(() => {
            if (a.matches('.select2-container')) a.querySelector('.select2-selection')?.focus();
            else if (a.matches('.ck-editor')) a.querySelector('.ck-editor__editable')?.focus();
            else el.focus({ preventScroll: true });
        }, 250);
    }

    // ---------- please wait ----------
    function spinnerHtml(btn, text) {
        const iconOnly = btn.classList.contains('btn-icon') || !btn.textContent.trim();
        return '<span class="spinner-border spinner-border-sm' + (iconOnly ? '' : ' me-1') + '" aria-hidden="true"></span>' + (iconOnly ? '' : '<span>' + text + '</span>');
    }

    window.spmWait = function (btn, on, text) {
        if (!btn) return;
        if (on) {
            if (btn.classList.contains('is-waiting')) return;
            btn.dataset.waitHtml = btn.tagName === 'INPUT' ? btn.value : btn.innerHTML;
            btn.classList.add('is-waiting');
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            if (text !== false) {
                const label = text || btn.dataset.wait || (btn.dataset.loading && btn.dataset.loading !== '...' ? btn.dataset.loading : L.wait);
                if (btn.tagName === 'INPUT') btn.value = label; else btn.innerHTML = spinnerHtml(btn, label);
            }
        } else if (btn.classList.contains('is-waiting')) {
            if (btn.dataset.waitHtml !== undefined) { if (btn.tagName === 'INPUT') btn.value = btn.dataset.waitHtml; else btn.innerHTML = btn.dataset.waitHtml; }
            delete btn.dataset.waitHtml;
            btn.classList.remove('is-waiting');
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
        }
    };

    function submitButtons(form) {
        const list = [...form.querySelectorAll('button:not([type]), button[type=submit], input[type=submit]')];
        if (form.id) list.push(...document.querySelectorAll(`button[form="${CSS.escape(form.id)}"], input[type=submit][form="${CSS.escape(form.id)}"]`));
        return [...new Set(list)];
    }

    function lock(form, submitter) {
        form.dataset.busy = '1';
        // a disabled button is not sent with the form, so keep its name=value (e.g. "save and add another")
        if (submitter && submitter.name) {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value; h.setAttribute('data-js-submitter', '');
            form.appendChild(h);
        }
        const buttons = submitButtons(form).filter(b => !b.hasAttribute('data-no-wait'));
        const main = submitter && buttons.includes(submitter) ? submitter : buttons[0];
        buttons.forEach(b => window.spmWait(b, true, b === main ? undefined : false));
        // the page stays when the answer is a download, a new tab or a GET page that is fast anyway
        if (form.target || form.hasAttribute('data-download') || (form.method || 'get').toLowerCase() === 'get') {
            setTimeout(() => unlock(form), 4000);
        }
    }

    function unlock(form) {
        delete form.dataset.busy;
        form.querySelectorAll('[data-js-submitter]').forEach(h => h.remove());
        submitButtons(form).forEach(b => window.spmWait(b, false));
    }

    // ---------- wiring ----------
    const off = form => { if (form && !form.hasAttribute('data-native-validate')) form.noValidate = true; };
    document.querySelectorAll('form').forEach(off);
    // forms added later (modals, AJAX): switch the browser bubbles off just before they are used
    document.addEventListener('click', e => { const b = e.target.closest('button, input[type=submit]'); b && off(b.form); }, true);
    document.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.form) off(e.target.form); }, true);

    document.addEventListener('submit', e => {
        const form = e.target;
        if (e.defaultPrevented) return; // an AJAX form handled it
        if (form.dataset.busy) { e.preventDefault(); return; }
        const submitter = e.submitter;
        if (!form.hasAttribute('data-no-validate') && !(submitter && submitter.formNoValidate)) {
            const bad = validateForm(form);
            if (bad.length) {
                e.preventDefault();
                form.classList.add('js-validated');
                focusField(bad[0]);
                if (bad.length > 1 && window.spmToast) window.spmToast(L.fix, 'error');
                return;
            }
        }
        const msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
        if (!form.hasAttribute('data-no-wait')) lock(form, submitter);
    });

    // re-check a field while the user fixes it
    const recheck = e => {
        const el = e.target;
        if (!el || !el.form || !el.matches('input, select, textarea')) return;
        if (el.classList.contains('is-invalid') || el.form.classList.contains('js-validated')) validateField(el);
    };
    if ($) $(document).on('input change changeDate', 'input, select, textarea', recheck); // jQuery also hears Select2 / datepicker changes
    else { document.addEventListener('input', recheck); document.addEventListener('change', recheck); }

    // back button (page restored from the browser cache): make the buttons usable again
    window.addEventListener('pageshow', e => { if (e.persisted) document.querySelectorAll('form[data-busy]').forEach(unlock); });
})();
