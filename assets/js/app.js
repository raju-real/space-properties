/* Space Property Management CRM - admin panel behaviour (no build step needed) */
(function () {
    'use strict';
    // the form token is read when it is used: the keep-alive below can replace it while the page is open
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = () => csrfMeta?.content;

    // ---- Session keep-alive + fresh form token ("page expired" / 419 prevention) ----
    // While someone is actually working (typing, clicking, scrolling) the page pings the server every
    // ~10 minutes, so a long form never outlives the session. An idle page is left alone, so the normal
    // idle log-out still happens. Coming back to a tab (or the Back button) refreshes the token at once.
    const pingMeta = document.querySelector('meta[name="session-ping"]');
    if (pingMeta && csrfMeta) {
        const lifetime = Math.max(2, parseInt(pingMeta.dataset.lifetime, 10) || 120) * 60000;
        const every = Math.min(10 * 60000, lifetime / 3);
        let lastPing = Date.now(), lastActivity = Date.now(), busy = false;
        const setToken = t => {
            if (!t) return;
            csrfMeta.content = t;
            document.querySelectorAll('input[name="_token"]').forEach(i => { i.value = t; });
        };
        const refresh = async () => {
            if (busy) return; busy = true;
            try {
                const r = await fetch(pingMeta.content, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                if (r.ok && !r.redirected) { setToken((await r.json()).token); lastPing = Date.now(); }
            } catch (e) { /* offline: try again later */ } finally { busy = false; }
        };
        ['keydown', 'mousedown', 'touchstart', 'input', 'wheel'].forEach(t => document.addEventListener(t, () => { lastActivity = Date.now(); }, { passive: true, capture: true }));
        setInterval(() => { if (Date.now() - lastPing >= every && Date.now() - lastActivity < every) refresh(); }, 60000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden && Date.now() - lastPing > 5 * 60000) refresh(); });
        window.addEventListener('pageshow', e => { if (e.persisted) refresh(); });
    }
    const T = window.SPM_LANG || {};

    // ---- Sidebar toggle (mobile) ----
    document.querySelectorAll('[data-toggle-sidebar]').forEach(btn =>
        btn.addEventListener('click', () => document.body.classList.toggle('sidebar-open')));
    document.querySelector('.sidebar-backdrop')?.addEventListener('click', () => document.body.classList.remove('sidebar-open'));

    // ---- Collapsible sidebar (desktop): remembered per user ----
    const collapseBtn = document.querySelector('[data-collapse-sidebar]');
    collapseBtn?.addEventListener('click', () => {
        const on = document.body.classList.toggle('sidebar-collapsed');
        collapseBtn.blur();
        fetch(collapseBtn.dataset.collapseSidebar, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ collapsed: on }),
        }).catch(() => {});
        setTimeout(() => window.dispatchEvent(new Event('resize')), 230); // tables re-fit the new width
    });
    // fly-out sub-menus and labels next to the icons
    document.querySelectorAll('.app-sidebar [data-flyout], .side-nav > a.nav-link[data-tip]').forEach(el => {
        let timer;
        const show = () => {
            if (!document.body.classList.contains('sidebar-collapsed') || window.innerWidth < 992) return;
            clearTimeout(timer);
            document.querySelectorAll('.app-sidebar .fly').forEach(o => o !== el && o.classList.remove('fly'));
            const r = el.getBoundingClientRect();
            el.classList.add('fly');
            const menu = el.querySelector('.submenu');
            let top = r.top;
            if (menu) top = Math.max(8, Math.min(r.top, window.innerHeight - menu.offsetHeight - 8));
            else top = r.top + (r.height - 34) / 2;
            el.style.setProperty('--fly-top', top + 'px');
        };
        const hide = () => { timer = setTimeout(() => el.classList.remove('fly'), 160); };
        el.addEventListener('mouseenter', show);
        el.addEventListener('mouseleave', hide);
        el.addEventListener('focusin', show);
        el.addEventListener('focusout', e => { if (!el.contains(e.relatedTarget)) hide(); });
    });
    // in the collapsed bar a group icon opens its fly-out instead of expanding the list
    document.querySelectorAll('.nav-group-toggle').forEach(btn => btn.addEventListener('click', e => {
        if (document.body.classList.contains('sidebar-collapsed') && window.innerWidth >= 992) {
            e.preventDefault(); e.stopImmediatePropagation();
            btn.closest('.nav-group').classList.add('fly');
        }
    }, true));

    // ---- Quick add: "+" beside a dynamic dropdown's label (partials.quick-add) ----
    const qaModalEl = document.getElementById('quickAddModal');
    if (qaModalEl) {
        const qaForm = document.getElementById('quickAddForm');
        const qaModal = bootstrap.Modal.getOrCreateInstance(qaModalEl);
        let qaTarget = null;
        const clearErrors = () => qaForm.querySelectorAll('.is-invalid').forEach(i => i.classList.remove('is-invalid'));
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-quick-add]');
            if (!btn) return;
            e.preventDefault();
            bootstrap.Tooltip.getInstance(btn)?.hide();
            qaTarget = document.querySelector(btn.dataset.target);
            qaForm.reset(); clearErrors();
            qaForm.list.value = btn.dataset.quickAdd;
            qaModalEl.querySelector('[data-qa-title]').textContent = btn.dataset.title;
            qaModalEl.querySelector('[data-qa-icon]').hidden = btn.dataset.icon !== '1';
            qaModalEl.querySelector('[data-qa-short]').hidden = btn.dataset.short !== '1';
            qaModalEl.querySelector('[data-qa-preview]').className = 'bi bi-house';
            qaModal.show();
        });
        qaModalEl.addEventListener('shown.bs.modal', () => qaForm.label_en.focus());
        qaForm.icon.addEventListener('input', () => { qaModalEl.querySelector('[data-qa-preview]').className = 'bi ' + qaForm.icon.value.trim(); });
        qaForm.addEventListener('submit', async e => {
            e.preventDefault(); clearErrors();
            if (!qaForm.label_en.value.trim()) { qaForm.label_en.classList.add('is-invalid'); qaForm.label_en.nextElementSibling.textContent = SPM_LANG.required || ''; return; }
            const body = new FormData(qaForm);
            if (qaModalEl.querySelector('[data-qa-icon]').hidden) body.delete('icon');
            if (qaModalEl.querySelector('[data-qa-short]').hidden) body.delete('short_code');
            const submit = qaForm.querySelector('[type=submit]');
            submit.disabled = true;
            try {
                const res = await fetch(qaForm.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }, body });
                const data = await res.json().catch(() => ({}));
                if (res.status === 422 && data.errors) {
                    Object.entries(data.errors).forEach(([name, msgs]) => {
                        const input = qaForm.elements[name];
                        if (!input) return;
                        input.classList.add('is-invalid');
                        const fb = input.closest('.col-12').querySelector('.invalid-feedback');
                        fb.textContent = msgs[0]; fb.style.display = 'block';
                    });
                    return;
                }
                if (!res.ok) throw new Error(data.message || res.statusText);
                if (qaTarget) {
                    // every dropdown of this list on the page gets the new value; the one clicked selects it
                    document.querySelectorAll('select').forEach(sel => {
                        const same = sel === qaTarget || (sel.name && sel.name === qaTarget.name);
                        if (!same || [...sel.options].some(o => o.value === data.key)) return;
                        const opt = new Option(data.label, data.key);
                        if (data.icon) opt.dataset.icon = data.icon;
                        if (data.short_code) opt.dataset.code = data.short_code;
                        sel.add(opt);
                    });
                    const existing = [...qaTarget.options].find(o => o.value === data.key);
                    if (existing) existing.textContent = data.label;
                    qaTarget.value = data.key;
                    qaTarget.dispatchEvent(new Event('change', { bubbles: true }));
                    if (window.jQuery && $(qaTarget).data('select2')) $(qaTarget).trigger('change.select2');
                }
                qaModal.hide();
                spmToast(data.existing ? SPM_LANG.qaExisting : SPM_LANG.qaAdded);
            } catch (err) {
                spmToast(err.message || 'Error', 'error');
            } finally { submit.disabled = false; }
        });
    }

    // ---- Property ID: choosing a type fills in <short code>-<number>; an ID the admin typed is never overwritten ----
    document.querySelectorAll('[data-code-from]').forEach(input => {
        const select = document.querySelector(input.dataset.codeFrom);
        if (!select) return;
        const autoField = document.getElementById('f_code_auto'); // new property only
        const fill = () => {
            const opt = select.selectedOptions[0];
            if (!opt || !opt.value) return;
            const code = (opt.dataset.code || input.dataset.codeFallback || 'P') + '-' + input.dataset.codeNumber;
            const current = input.value.trim().toUpperCase();
            if (current !== '' && current !== (input.dataset.lastAuto || '').toUpperCase()) return; // typed by hand: keep it
            input.value = code;
            input.dataset.lastAuto = code;
            if (autoField) autoField.value = code;
            input.dispatchEvent(new Event('input', { bubbles: true })); // clears an old validation message
        };
        // Select2 fires jQuery's change event, which addEventListener does not hear
        if (window.jQuery) jQuery(select).on('change', fill); else select.addEventListener('change', fill);
        if (input.value.trim() === '') fill(); // a type already chosen (validation error, default)
    });

    // ---- Property thumbnail: preview the chosen photo or video before saving ----
    document.addEventListener('change', e => {
        const input = e.target.closest('[data-thumb-input]');
        if (!input) return;
        const box = document.querySelector(input.dataset.thumbInput);
        const file = input.files && input.files[0];
        if (!box || !file) return;
        const url = URL.createObjectURL(file);
        box.replaceChildren();
        const el = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
        el.src = url;
        if (el.tagName === 'VIDEO') Object.assign(el, { muted: true, autoplay: true, loop: true, playsInline: true });
        box.appendChild(el);
    });

    // ---- Photo & video manager (admin/properties/_media): order, cover, caption, delete by AJAX ----
    document.querySelectorAll('[data-media-manager]').forEach(mgr => {
        const send = (url, method, payload) => fetch(url, {
            method, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: payload ? JSON.stringify(payload) : undefined,
        }).then(async r => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || r.statusText); return d; });
        const refresh = section => {
            const items = section.querySelectorAll('.mm-item');
            items.forEach((it, i) => it.classList.toggle('is-cover', section.dataset.mmType === 'photo' && i === 0));
            section.querySelector('[data-mm-count]').textContent = items.length;
            section.querySelector('.mm-empty').hidden = items.length > 0;
        };
        mgr.addEventListener('mm:refresh', e => refresh(e.detail));
        mgr.addEventListener('click', async e => {
            const btn = e.target.closest('[data-mm]');
            if (!btn) return;
            e.preventDefault();
            const item = btn.closest('.mm-item'), section = btn.closest('.mm-section'), grid = item.parentElement, action = btn.dataset.mm;
            if (action === 'delete' && !confirm(mgr.dataset.confirmDelete)) return;
            item.classList.add('mm-busy');
            try {
                if (action === 'delete') {
                    const d = await send(item.dataset.delete, 'DELETE');
                    item.remove(); refresh(section); spmToast(d.message);
                    return;
                }
                const d = await send(item.dataset.update, 'PATCH', { move: action });
                // put the tiles in the order the server now has
                d.order.forEach(id => { const el = grid.querySelector(`.mm-item[data-id="${id}"]`); if (el) grid.appendChild(el); });
                refresh(section);
                if (action === 'first') spmToast(d.message);
            } catch (err) { spmToast(err.message, 'error'); }
            finally { item.classList.remove('mm-busy'); }
        });
        const saveCaption = async input => {
            if (input.value === input.defaultValue) return;
            try {
                await send(input.closest('.mm-item').dataset.update, 'PATCH', { caption: input.value });
                input.defaultValue = input.value;
                input.classList.add('mm-saved'); setTimeout(() => input.classList.remove('mm-saved'), 1200);
            } catch (err) { spmToast(err.message, 'error'); }
        };
        mgr.addEventListener('change', e => { if (e.target.matches('.mm-caption')) saveCaption(e.target); });
        // Enter saves the caption (and must not submit the surrounding property form)
        mgr.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('.mm-caption')) { e.preventDefault(); saveCaption(e.target); } });
    });

    // ---- Drag & drop sorting (mouse, pen and touch; no library) ----
    // spmSortable(list, { item: '.row', grid: false, onEnd(ids, movedEl) {} })
    // Items need data-sort-id or data-id. On touch only [data-drag-handle] starts a drag, so the page can still scroll.
    window.spmSortable = function (list, opts) {
        const itemSel = opts.item || '[data-sort-id]';
        const idOf = el => el.dataset.sortId || el.dataset.id;
        let st = null, scrollTimer = null;
        const items = () => [...list.children].filter(c => c.matches(itemSel));
        list.addEventListener('dragstart', e => e.preventDefault()); // no native image/link dragging
        list.addEventListener('pointerdown', e => {
            if (e.button !== 0 || st) return;
            const it = e.target.closest(itemSel);
            if (!it || it.parentElement !== list) return;
            const onHandle = !!e.target.closest('[data-drag-handle]');
            if (!onHandle && (e.pointerType !== 'mouse' || e.target.closest('input, textarea, select, button, label, video, iframe, .mm-tools'))) return;
            st = { it, x0: e.clientX, y0: e.clientY, id: e.pointerId, started: false, before: items().map(idOf).join(',') };
        });
        const start = e => {
            const r = st.it.getBoundingClientRect();
            const ghost = st.it.cloneNode(true);
            ghost.classList.add('sort-ghost');
            Object.assign(ghost.style, { width: r.width + 'px', height: r.height + 'px', left: r.left + 'px', top: r.top + 'px' });
            document.body.appendChild(ghost);
            st.ghost = ghost; st.dx = e.clientX - r.left; st.dy = e.clientY - r.top; st.started = true;
            st.it.classList.add('sort-placeholder');
            document.body.classList.add('is-sorting');
            try { list.setPointerCapture?.(st.id); } catch {}
            scrollTimer = setInterval(() => { // scroll the page while dragging near the top / bottom edge
                if (!st || st.lastY == null) return;
                const edge = 70;
                if (st.lastY < edge) window.scrollBy(0, -Math.ceil((edge - st.lastY) / 4));
                else if (st.lastY > innerHeight - edge) window.scrollBy(0, Math.ceil((st.lastY - innerHeight + edge) / 4));
            }, 16);
        };
        document.addEventListener('pointermove', e => {
            if (!st || e.pointerId !== st.id) return;
            if (!st.started) {
                if (Math.hypot(e.clientX - st.x0, e.clientY - st.y0) < 6) return;
                start(e);
            }
            e.preventDefault();
            st.lastY = e.clientY;
            st.ghost.style.left = (e.clientX - st.dx) + 'px';
            st.ghost.style.top = (e.clientY - st.dy) + 'px';
            const over = document.elementFromPoint(e.clientX, e.clientY)?.closest(itemSel);
            if (!over || over === st.it || over.parentElement !== list) return;
            const r = over.getBoundingClientRect();
            const after = opts.grid ? (e.clientY > r.bottom - 4 || (e.clientY > r.top && e.clientX > r.left + r.width / 2)) : e.clientY > r.top + r.height / 2;
            list.insertBefore(st.it, after ? over.nextSibling : over);
        }, { passive: false });
        const finish = e => {
            if (!st || (e && e.pointerId !== st.id)) return;
            const s = st; st = null;
            clearInterval(scrollTimer);
            if (!s.started) return;
            s.ghost.remove();
            s.it.classList.remove('sort-placeholder');
            document.body.classList.remove('is-sorting');
            // the click that ends a drag must not open the photo / link underneath
            const block = ev => { ev.stopPropagation(); ev.preventDefault(); };
            window.addEventListener('click', block, { capture: true, once: true });
            setTimeout(() => window.removeEventListener('click', block, { capture: true }), 50);
            const ids = items().map(idOf);
            if (ids.join(',') !== s.before) opts.onEnd?.(ids, s.it);
        };
        document.addEventListener('pointerup', finish);
        document.addEventListener('pointercancel', finish);
        return { items, idOf };
    };

    // Photos & videos of a property: drag to reorder, saved at once
    document.querySelectorAll('[data-media-manager][data-order]').forEach(mgr => {
        mgr.querySelectorAll('.mm-section').forEach(section => {
            const grid = section.querySelector('.mm-grid');
            spmSortable(grid, {
                item: '.mm-item', grid: true,
                onEnd: async (ids, moved) => {
                    moved.classList.add('mm-busy');
                    mgr.dispatchEvent(new CustomEvent('mm:refresh', { detail: section })); // cover badge moves at once
                    try {
                        const r = await fetch(mgr.dataset.order, {
                            method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                            body: JSON.stringify({ type: section.dataset.mmType, ids }),
                        });
                        const d = await r.json().catch(() => ({}));
                        if (!r.ok) throw new Error(d.message || r.statusText);
                        mgr.dispatchEvent(new CustomEvent('mm:refresh', { detail: section }));
                        spmToast(d.message);
                    } catch (err) { spmToast(err.message, 'error'); setTimeout(() => location.reload(), 1500); }
                    finally { moved.classList.remove('mm-busy'); }
                },
            });
        });
    });

    // Properties -> Website Order
    const woList = document.querySelector('[data-website-order]');
    if (woList) {
        const status = document.querySelector('[data-wo-status]');
        const label = status.innerHTML;
        let saveTimer, saving = Promise.resolve();
        const renumber = () => woList.querySelectorAll('[data-wo-pos]').forEach((el, i) => { el.textContent = i + 1; });
        const save = () => {
            renumber();
            status.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>' + SPM_LANG.saving;
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => {
                const ids = [...woList.children].map(li => li.dataset.sortId);
                saving = saving.then(() => fetch(woList.dataset.websiteOrder, {
                    method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ ids }),
                }).then(async r => {
                    const d = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(d.message || r.statusText);
                    status.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>' + d.message;
                    woList.querySelectorAll('.badge-soft-warning').forEach(b => b.remove());
                    setTimeout(() => { status.innerHTML = label; }, 2500);
                }).catch(err => { status.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>' + err.message; spmToast(err.message, 'error'); }));
            }, 400);
        };
        spmSortable(woList, { item: '.wo-row', onEnd: save });
        woList.addEventListener('click', e => {
            const b = e.target.closest('[data-wo-move]');
            if (!b) return;
            const li = b.closest('.wo-row');
            if (b.dataset.woMove === 'top') woList.prepend(li); else woList.append(li);
            li.classList.add('wo-flash'); setTimeout(() => li.classList.remove('wo-flash'), 900);
            li.scrollIntoView({ block: 'nearest' });
            save();
        });
    }

    // ---- Building charges: the total adds itself up, unless it was typed by hand ----
    window.spmCharges = function (box) {
        if (box._charges) return box._charges;
        const inputs = () => [...box.querySelectorAll('[data-charge]')];
        const total = box.querySelector('[data-charge-total]');
        const sumEl = box.querySelector('[data-charge-sum]');
        const manualBadge = box.querySelector('[data-charge-manual]');
        const fmt = n => (Math.round(n * 100) / 100).toLocaleString('en-IN');
        const sum = () => inputs().reduce((s, i) => s + (parseFloat(i.value) || 0), 0);
        const setManual = on => { box.dataset.manual = on ? '1' : ''; if (manualBadge) manualBadge.hidden = !on; };
        const update = () => {
            const s = sum();
            if (sumEl) sumEl.textContent = (window.SPM_LANG?.currency || '') + ' ' + fmt(s);
            if (box.dataset.manual !== '1') total.value = s ? Math.round(s * 100) / 100 : (inputs().some(i => i.value !== '') ? 0 : total.value);
        };
        // an existing total that differs from the charges was set by hand
        setManual(total.value !== '' && Math.abs((parseFloat(total.value) || 0) - sum()) > 0.009 && inputs().some(i => i.value !== ''));
        box.addEventListener('input', e => {
            if (e.target.matches('[data-charge]')) update();
            if (e.target === total) setManual(Math.abs((parseFloat(total.value) || 0) - sum()) > 0.009);
        });
        box.querySelector('[data-charge-recalc]')?.addEventListener('click', () => { setManual(false); update(); total.focus(); });
        update();
        return box._charges = {
            fill(charges, totalValue) { // used by the bill modal and the agreement form (unit picked)
                inputs().forEach(i => { const k = i.name.match(/\[([^\]]+)\]/)[1]; i.value = charges && charges[k] != null && charges[k] !== '' ? +charges[k] : ''; });
                total.value = totalValue != null ? +totalValue : '';
                setManual(totalValue != null && Math.abs((+totalValue || 0) - sum()) > 0.009);
                update();
            },
        };
    };
    document.querySelectorAll('[data-charge-box]').forEach(spmCharges);

    // ---- "Add more" document rows ----
    document.querySelectorAll('[data-doc-rows]').forEach(wrap => {
        let n = 1;
        const first = wrap.querySelector('[data-doc-row]');
        wrap.addEventListener('click', e => {
            if (e.target.closest('[data-doc-add]')) {
                const row = first.cloneNode(true);
                row.querySelectorAll('input').forEach(i => { i.value = ''; i.name = i.name.replace(/documents\[\d+\]/, `documents[${n}]`); i.classList.remove('is-invalid'); });
                n++;
                wrap.querySelector('[data-doc-add]').parentElement.before(row);
                row.querySelector('input[type=text]').focus();
            }
            const rm = e.target.closest('[data-doc-remove]');
            if (rm) {
                const rows = wrap.querySelectorAll('[data-doc-row]');
                const row = rm.closest('[data-doc-row]');
                if (rows.length > 1) row.remove(); else row.querySelectorAll('input').forEach(i => { i.value = ''; });
            }
        });
        // picking a file fills an empty title with the file's name
        wrap.addEventListener('change', e => {
            if (!e.target.matches('input[type=file]') || !e.target.files[0]) return;
            const title = e.target.closest('[data-doc-row]').querySelector('input[type=text]');
            if (!title.value) title.value = e.target.files[0].name.replace(/\.[^.]+$/, '').slice(0, 150);
        });
    });

    // ---- Toasts ----
    window.spmToast = function (message, type = 'success') {
        let wrap = document.querySelector('.toast-container');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(wrap);
        }
        const el = document.createElement('div');
        el.className = `toast align-items-center text-bg-${type === 'error' ? 'danger' : type} border-0`;
        el.setAttribute('role', 'status');
        el.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
        el.querySelector('.toast-body').textContent = message;
        wrap.appendChild(el);
        new bootstrap.Toast(el, { delay: 3500 }).show();
    };

    // Confirm before submit, Bootstrap validation and the "Please wait" button: see assets/js/forms.js


    // ---- AJAX PATCH helper ----
    async function patch(url, data) {
        const res = await fetch(url, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify(data || {})
        });
        if (!res.ok) throw new Error((await res.json().catch(() => ({}))).message || res.statusText);
        return res.json();
    }

    // ---- Property active / inactive switch ----
    document.querySelectorAll('[data-toggle-active]').forEach(input => {
        input.addEventListener('change', async () => {
            const row = input.closest('tr, .property-card');
            try {
                const r = await patch(input.dataset.toggleActive);
                input.checked = r.is_active;
                row?.classList.toggle('row-inactive', !r.is_active);
                const label = input.closest('.form-check')?.querySelector('.form-check-label');
                if (label) label.textContent = r.is_active ? (T.active || 'Active') : (T.inactive || 'Inactive');
                spmToast(r.message);
            } catch (err) {
                input.checked = !input.checked;
                spmToast(err.message, 'error');
            }
        });
    });

    // ---- Quick status dropdown (property status / lead stage) ----
    document.querySelectorAll('[data-quick-status]').forEach(sel => {
        sel.dataset.prev = sel.value;
        sel.addEventListener('change', async () => {
            const field = sel.dataset.field || 'status';
            if (sel.value === 'lost' && field === 'stage') {
                const reason = prompt(T.lostReason || 'Reason for losing this lead?');
                if (reason === null) { sel.value = sel.dataset.prev; return; }
                var extra = { lost_reason: reason };
            }
            try {
                const r = await patch(sel.dataset.quickStatus, Object.assign({ [field]: sel.value }, extra || {}));
                sel.dataset.prev = sel.value;
                if (r.color) sel.className = sel.className.replace(/status-\w+/g, '') + ' status-' + r.color;
                spmToast(r.message);
            } catch (err) {
                sel.value = sel.dataset.prev;
                spmToast(err.message, 'error');
            }
        });
    });

    // ---- Per-page selector ----
    document.querySelectorAll('[data-per-page]').forEach(sel => sel.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', sel.value);
        url.searchParams.delete('page');
        window.location = url.toString();
    }));

    // ---- Auto-submit filters on select change ----
    document.querySelectorAll('form[data-auto-filter] select').forEach(sel =>
        sel.addEventListener('change', () => sel.form.requestSubmit ? sel.form.requestSubmit() : sel.form.submit()));

    // ---- Select2 dropdowns (every form-select; remote ones search clients / properties) ----
    const $ = window.jQuery;
    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
    function iconTemplate(opt) {
        if (!opt.id || !opt.element || !opt.element.dataset.icon) return opt.text;
        return $('<span><i class="bi ' + escapeHtml(opt.element.dataset.icon) + ' me-2"></i>' + escapeHtml(opt.text) + '</span>');
    }
    function initSelect2(el) {
        if (!$ || !$.fn.select2 || el.classList.contains('select2-hidden-accessible')) return;
        const first = el.options[0];
        const hasEmpty = first && first.value === '';
        const remote = el.dataset.remote;
        const size = el.classList.contains('form-select-sm') ? 'select2--small' : (el.classList.contains('form-select-lg') ? 'select2--large' : '');
        if (remote && !el.multiple && !hasEmpty) el.insertBefore(new Option('', ''), el.firstChild);
        const opts = {
            theme: 'bootstrap-5',
            width: el.style.width && el.style.width !== '100%' ? 'style' : '100%',
            language: T.locale === 'bn' ? 'bn' : 'en',
            placeholder: el.getAttribute('placeholder') || el.dataset.placeholder || (hasEmpty && first.text.trim() ? first.text : (T.select || '-- Select --')),
            allowClear: !el.required && (hasEmpty || !!remote),
            minimumResultsForSearch: remote ? 0 : 8,
            dropdownParent: $(el.closest('.modal, .offcanvas') || document.body),
            selectionCssClass: size,
            dropdownCssClass: size,
        };
        if (el.hasAttribute('data-icons')) { opts.templateResult = iconTemplate; opts.templateSelection = iconTemplate; }
        if (remote) {
            opts.ajax = {
                url: remote, dataType: 'json', delay: 250,
                data: params => ({ q: params.term || '' }),
                processResults: data => ({ results: data }),
            };
        }
        $(el).select2(opts);
        if (el.classList.contains('is-invalid')) $(el).next('.select2-container').addClass('is-invalid');
        // let ordinary listeners (auto filters, price fill...) see the change; inline onchange already runs via jQuery
        $(el).on('select2:select select2:unselect select2:clear', function (e) {
            if (!el.onchange) el.dispatchEvent(new Event('change', { bubbles: true }));
            if (remote) el.dispatchEvent(new CustomEvent('remote-change', { detail: e.type === 'select2:select' ? e.params.data : null }));
        });
    }
    window.spmInitSelects = function (root) {
        (root || document).querySelectorAll('select.form-select, select[data-remote]').forEach(el => {
            if (el.matches('[data-no-select2], [data-quick-status], [data-per-page]') || el.closest('table, .table')) return;
            initSelect2(el);
        });
    };
    spmInitSelects();
    // keyboard: open the search box with focus
    $ && $(document).on('select2:open', () => setTimeout(() => document.querySelector('.select2-container--open .select2-search__field')?.focus(), 0));

    // Fill agreed price from selected property
    document.querySelectorAll('[data-price-target]').forEach(el => el.addEventListener('remote-change', e => {
        const target = document.querySelector(el.dataset.priceTarget);
        if (target && e.detail && e.detail.price && !target.value) target.value = Math.round(e.detail.price);
    }));

    // ---- Bootstrap datepicker for every date / date-time / month field ----
    // The visible box shows a friendly date (21 Dec 2026); a hidden input keeps the ISO value the server expects.
    const pad = n => String(n).padStart(2, '0');
    const iso = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const parseIso = s => { const m = /^(\d{4})-(\d{2})(?:-(\d{2}))?/.exec(s || ''); return m ? new Date(+m[1], +m[2] - 1, +(m[3] || 1)) : null; };
    function initDatepicker(input) {
        if (!$ || !$.fn.datepicker || input.dataset.native !== undefined || input.dataset.dp) return;
        const kind = input.type; // date | datetime-local | month
        const vis = document.createElement('input');
        vis.type = 'text';
        vis.className = input.className + ' dp-input';
        vis.placeholder = input.placeholder || (kind === 'month' ? (T.pickMonth || 'Select month') : (T.pickDate || 'Select date'));
        vis.autocomplete = 'off';
        vis.setAttribute('inputmode', 'none');
        vis.id = (input.id || ('dp' + Math.random().toString(36).slice(2))) + '_dp';
        if (input.required) { vis.required = true; input.required = false; }
        if (input.disabled) vis.disabled = true;
        input.dataset.dp = '1';
        input.type = 'hidden';
        if (input.id) document.querySelectorAll('label[for="' + input.id + '"]').forEach(l => l.htmlFor = vis.id);

        let time = null, wrap = null;
        if (kind === 'datetime-local') {
            wrap = document.createElement('div');
            wrap.className = 'input-group dp-group' + (input.classList.contains('form-control-sm') ? ' input-group-sm' : '');
            time = document.createElement('input');
            time.type = 'time';
            time.className = 'form-control dp-time' + (input.classList.contains('is-invalid') ? ' is-invalid' : '');
            time.setAttribute('aria-label', T.time || 'Time');
            input.after(wrap);
            wrap.append(vis, time);
        } else {
            wrap = document.createElement('div');
            wrap.className = 'dp-wrap';
            input.after(wrap);
            wrap.append(vis);
        }
        wrap.insertAdjacentHTML('beforeend', '<i class="bi bi-calendar3 dp-icon"></i>');

        const month = kind === 'month';
        const opts = {
            format: month ? 'MM yyyy' : 'dd M yyyy', autoclose: true, todayHighlight: true, clearBtn: !vis.required,
            todayBtn: month ? false : 'linked', language: T.locale === 'bn' ? 'bn' : 'en', orientation: 'bottom auto',
            minViewMode: month ? 1 : 0, startView: month ? 1 : 0, zIndexOffset: 1060,
            container: input.closest('.modal') ? input.closest('.modal') : 'body',
        };
        if (input.min) opts.startDate = parseIso(input.min);
        if (input.max) opts.endDate = parseIso(input.max);
        const $vis = $(vis).datepicker(opts);

        const sync = () => {
            const d = $vis.datepicker('getDate');
            let v = '';
            if (d && vis.value) {
                if (month) v = d.getFullYear() + '-' + pad(d.getMonth() + 1);
                else if (time) { if (!time.value) time.value = '10:00'; v = iso(d) + 'T' + time.value; }
                else v = iso(d);
            }
            if (input.value !== v) { input.value = v; input.dispatchEvent(new Event('change', { bubbles: true })); }
        };
        const start = parseIso(input.value);
        if (start) $vis.datepicker('update', start);
        if (time && /T(\d{2}:\d{2})/.test(input.value)) time.value = RegExp.$1;
        $vis.on('changeDate clearDate', sync);
        vis.addEventListener('change', () => { if (!vis.value) $vis.datepicker('clearDates'); sync(); });
        time && time.addEventListener('change', sync);
        // phones: do not pop the keyboard; the calendar is enough
        vis.addEventListener('focus', () => vis.select());
    }
    window.spmInitDates = function (root) {
        (root || document).querySelectorAll('input[type=date], input[type=datetime-local], input[type=month]').forEach(initDatepicker);
    };
    spmInitDates();

    // ---- Rich text editor (CKEditor 5, GPL) for textarea[data-editor] ----
    const editorAreas = document.querySelectorAll('textarea[data-editor]');
    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src; s.onload = resolve; s.onerror = reject;
            document.head.appendChild(s);
        });
    }
    if (editorAreas.length && T.editorUrl) {
        loadScript(T.editorUrl)
            .then(() => T.locale === 'bn' ? loadScript(T.editorLangUrl).catch(() => {}) : null)
            .then(() => editorAreas.forEach(area => {
                const full = area.dataset.editor === 'full';
                if (area.required) area.dataset.required = '1'; // checked by forms.js (the hidden textarea cannot use the browser check)
                area.required = false;
                ClassicEditor.create(area, {
                    language: T.locale === 'bn' ? 'bn' : 'en',
                    placeholder: area.placeholder || '',
                    toolbar: full
                        ? ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'outdent', 'indent', '|', 'blockQuote', 'insertTable', '|', 'undo', 'redo']
                        : ['bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
                    heading: { options: [
                        { model: 'paragraph', title: T.paragraph || 'Paragraph', class: 'ck-heading_paragraph' },
                        { model: 'heading2', view: 'h3', title: T.heading || 'Heading', class: 'ck-heading_heading2' },
                        { model: 'heading3', view: 'h4', title: T.subHeading || 'Sub heading', class: 'ck-heading_heading3' },
                    ] },
                    link: { addTargetToExternalLinks: true },
                }).then(editor => {
                    area.classList.contains('is-invalid') && editor.ui.view.element.classList.add('is-invalid');
                    editor.model.document.on('change:data', () => {
                        editor.updateSourceElement();
                        if (editor.ui.view.element.classList.contains('is-invalid')) area.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    area.form && area.form.addEventListener('submit', () => editor.updateSourceElement());
                }).catch(err => console.error(err));
            }))
            .catch(() => {}); // editor unavailable: the plain textarea still works
    }

    // ---- Existing / new client switch on quick forms ----
    document.querySelectorAll('[data-client-mode]').forEach(radio => radio.addEventListener('change', () => {
        const mode = document.querySelector('[data-client-mode]:checked').value;
        document.querySelectorAll('[data-client-pane]').forEach(p => p.classList.toggle('d-none', p.dataset.clientPane !== mode));
    }));

    // ---- Duplicate client detection while typing a mobile number ----
    document.querySelectorAll('[data-dup-check]').forEach(input => {
        let timer;
        const box = document.querySelector(input.dataset.dupCheck);
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                const v = input.value.replace(/\D/g, '');
                if (!box) return;
                if (v.length < 6) { box.innerHTML = ''; return; }
                const url = new URL(document.querySelector('meta[name="dup-url"]').content);
                url.searchParams.set('mobile', input.value);
                if (input.dataset.except) url.searchParams.set('except', input.dataset.except);
                const list = await fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.json()).catch(() => []);
                box.innerHTML = list.length ? `<div class="alert alert-warning py-2 px-3 mt-2 small mb-0"><i class="bi bi-exclamation-triangle me-1"></i>${T.dupFound || 'Possible duplicate client:'} ` +
                    list.map(c => `<a href="${c.url}" target="_blank" class="fw-600">${c.code} ${c.name.replace(/</g, '&lt;')} (${c.mobile})</a>`).join(', ') + '</div>' : '';
            }, 400);
        });
    });

    // ---- Live image preview for uploads ----
    document.querySelectorAll('input[type=file][data-preview]').forEach(input => input.addEventListener('change', () => {
        const box = document.querySelector(input.dataset.preview);
        if (!box) return;
        box.innerHTML = '';
        [...input.files].forEach(f => {
            if (!f.type.startsWith('image/')) {
                box.insertAdjacentHTML('beforeend', `<span class="badge badge-soft-secondary me-1 mb-1">${f.name.replace(/</g, '&lt;')}</span>`);
                return;
            }
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.className = 'thumb me-1 mb-1';
            box.appendChild(img);
        });
    }));

    // ---- Tables on every screen size ----
    // Columns that do not fit are hidden from the right; each row gets a (+) button (or click the row)
    // that opens a line below with the hidden values. Nothing is copied: the real cell contents move,
    // so buttons, switches and dropdowns inside them keep working.
    const RT = new Set();
    function rtLabel(th) { return (th.dataset.label || th.textContent || '').replace(/\s+/g, ' ').trim(); }
    function rtClose(tr) {
        const child = tr.nextElementSibling;
        if (child && child.classList.contains('rt-child')) {
            child.querySelectorAll('dd').forEach(dd => {
                const cell = tr.cells[+dd.dataset.col];
                while (dd.firstChild) cell.appendChild(dd.firstChild);
            });
            child.remove();
        }
        tr.classList.remove('rt-open');
    }
    function rtOpen(table, tr) {
        const st = table._rt;
        const child = document.createElement('tr');
        child.className = 'rt-child';
        const td = document.createElement('td');
        td.colSpan = st.ths.length - st.hidden.length;
        const dl = document.createElement('dl');
        dl.className = 'rt-details';
        st.hidden.slice().sort((a, b) => a - b).forEach(i => {
            const cell = tr.cells[i];
            if (!cell || !cell.textContent.trim() && !cell.querySelector('img,input,select,button,a,.badge')) return;
            const dt = document.createElement('dt');
            dt.textContent = rtLabel(st.ths[i]) || cell.dataset.label || '';
            const dd = document.createElement('dd');
            dd.dataset.col = i;
            while (cell.firstChild) dd.appendChild(cell.firstChild);
            dl.append(dt, dd);
        });
        td.appendChild(dl);
        child.appendChild(td);
        tr.after(child);
        tr.classList.add('rt-open');
    }
    function rtRows(table) {
        const n = table._rt.ths.length;
        return [...table.tBodies].flatMap(b => [...b.rows]).filter(r => !r.classList.contains('rt-child') && r.cells.length === n);
    }
    function rtLayout(table) {
        const st = table._rt;
        const wrap = table.parentElement;
        if (!table.offsetParent || !wrap.clientWidth) return; // hidden (tab, modal): done when shown
        rtRows(table).forEach(rtClose);
        st.ths.forEach((th, i) => { th.classList.remove('rt-hide'); rtRows(table).forEach(r => r.cells[i].classList.remove('rt-hide')); });
        st.hidden = [];
        const order = st.ths.map((th, i) => i).filter(i => !st.keep.has(i))
            .sort((a, b) => (+(st.ths[a].dataset.rtPriority || 0) - +(st.ths[b].dataset.rtPriority || 0)) || b - a);
        while (table.offsetWidth > wrap.clientWidth + 1 && order.length) {
            const i = order.shift();
            st.hidden.push(i);
            st.ths[i].classList.add('rt-hide');
            rtRows(table).forEach(r => r.cells[i].classList.add('rt-hide'));
        }
        table.classList.toggle('rt-has-hidden', st.hidden.length > 0);
        rtRows(table).forEach(r => {
            let btn = r.querySelector(':scope > td .rt-toggle');
            if (st.hidden.length && !btn) {
                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rt-toggle';
                btn.setAttribute('aria-label', T.more || 'More');
                btn.innerHTML = '<i class="bi bi-plus-lg"></i>';
                const first = r.cells[st.ths.findIndex((th, i) => !st.hidden.includes(i))];
                first.insertBefore(btn, first.firstChild);
            } else if (!st.hidden.length && btn) {
                btn.remove();
            }
        });
    }
    function rtInit(table) {
        if (table._rt || table.dataset.rtOff !== undefined || !table.tHead || table.tHead.rows.length !== 1) return;
        const ths = [...table.tHead.rows[0].cells];
        if (ths.length < 3 || ths.some(th => th.colSpan > 1)) return;
        const keep = new Set([0]);
        ths.forEach((th, i) => { if (th.dataset.rtKeep !== undefined) keep.add(i); });
        // keep the action column (buttons / forms at the end of each row)
        const last = ths.length - 1;
        const sample = [...table.tBodies].flatMap(b => [...b.rows]).find(r => r.cells.length === ths.length);
        if (!rtLabel(ths[last]) || (sample && sample.cells[last].querySelector('form, .btn, .dropdown'))) keep.add(last);
        table._rt = { ths, keep, hidden: [] };
        table.classList.add('rt-on');
        table.addEventListener('click', e => {
            const tr = e.target.closest('tr');
            if (!tr || tr.parentElement.tagName !== 'TBODY' || tr.classList.contains('rt-child') || !table._rt.hidden.length) return;
            const onToggle = e.target.closest('.rt-toggle');
            if (!onToggle && e.target.closest('a, button, input, select, textarea, label, form, .dropdown, .select2-container')) return;
            tr.classList.contains('rt-open') ? rtClose(tr) : rtOpen(table, tr);
        });
        RT.add(table);
        rtLayout(table);
    }
    window.spmTables = function (root) { (root || document).querySelectorAll('table.table').forEach(rtInit); };
    spmTables();
    let rtTimer;
    window.addEventListener('resize', () => { clearTimeout(rtTimer); rtTimer = setTimeout(() => RT.forEach(rtLayout), 150); });
    document.addEventListener('shown.bs.tab', () => RT.forEach(rtLayout));
    document.addEventListener('shown.bs.modal', () => RT.forEach(rtLayout));
    document.addEventListener('shown.bs.collapse', () => RT.forEach(rtLayout));
    window.addEventListener('load', () => RT.forEach(rtLayout)); // images / fonts can change widths

    // ---- Bootstrap tooltips ----
    // Every icon-only button / link (no visible text) gets a styled tooltip from its title or
    // aria-label, created on first hover / focus, so rows added later by JS are covered too.
    // [data-bs-toggle="tooltip"] always gets one; data-no-tip opts out; the sidebar has its own.
    const TIP_SEL = 'a, button, .btn, [data-bs-toggle="tooltip"]';
    const TIPS = new Set();
    const tipText = el => (el.getAttribute('title') || el.getAttribute('data-bs-original-title') || el.getAttribute('data-bs-title') || el.getAttribute('aria-label') || '').trim();
    function isIconOnly(el) {
        if (!el.querySelector('i.bi, svg')) return false;
        let text = el.innerText || '';
        el.querySelectorAll('.badge').forEach(b => { text = text.replace(b.innerText, ''); });
        return text.trim() === '';
    }
    function initTip(e) {
        const el = e.target.closest && e.target.closest(TIP_SEL);
        if (!el || el.hasAttribute('data-no-tip') || el.closest('.side-nav, .tooltip')) return;
        if (bootstrap.Tooltip.getInstance(el)) return;
        const text = tipText(el);
        if (!text || !(el.matches('[data-bs-toggle="tooltip"]') || isIconOnly(el))) return;
        if (!el.getAttribute('aria-label') && !el.innerText.trim()) el.setAttribute('aria-label', text);
        const tip = new bootstrap.Tooltip(el, {
            title: text, customClass: 'spm-tip', container: 'body', trigger: 'hover focus',
            placement: el.dataset.bsPlacement || 'top', delay: { show: 80, hide: 40 }, fallbackPlacements: ['top', 'bottom', 'left', 'right'],
        });
        TIPS.add(tip);
        if (e.type === 'focusin' ? el.matches(':focus-visible') : true) tip.show();
    }
    document.addEventListener('mouseover', initTip);
    document.addEventListener('focusin', initTip);
    // a click opens a modal / dropdown / new page: never leave a tooltip hanging
    document.addEventListener('click', () => TIPS.forEach(t => { if (t._element && t._element.isConnected) t.hide(); else { t.dispose(); TIPS.delete(t); } }), true);
    document.addEventListener('show.bs.dropdown', e => bootstrap.Tooltip.getInstance(e.target)?.hide());

    // ---- Dropdowns that open on hover (header "Quick add"); click / tap still works ----
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('.hover-dropdown').forEach(wrap => {
            const btn = wrap.querySelector('[data-bs-toggle="dropdown"]');
            if (!btn) return;
            const dd = bootstrap.Dropdown.getOrCreateInstance(btn);
            let timer;
            wrap.addEventListener('mouseenter', () => { clearTimeout(timer); dd.show(); });
            wrap.addEventListener('mouseleave', () => { clearTimeout(timer); timer = setTimeout(() => dd.hide(), 180); });
            wrap.addEventListener('shown.bs.dropdown', () => wrap.classList.add('open'));
            wrap.addEventListener('hidden.bs.dropdown', () => wrap.classList.remove('open'));
        });
        // already open from hover: a click on its button keeps it open instead of toggling it shut
        // (window capture runs before Bootstrap's own capture listener on document)
        window.addEventListener('click', e => {
            const btn = e.target.closest && e.target.closest('.hover-dropdown > [data-bs-toggle="dropdown"]');
            if (btn && btn.classList.contains('show')) { e.preventDefault(); e.stopPropagation(); }
        }, true);
    }

    // ---- Remember active tab on detail pages ----
    document.querySelectorAll('[data-remember-tab] button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', () => history.replaceState(null, '', btn.dataset.bsTarget));
    });
    function showHashTab() {
        if (!location.hash) return;
        const btn = document.querySelector(`[data-remember-tab] button[data-bs-target="#${CSS.escape(location.hash.slice(1))}"]`);
        if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
    }
    showHashTab();
    window.addEventListener('hashchange', showHashTab); // menu links such as Settings#website on the same page

    // ---- Service worker (installable app on Android) ----
    if ('serviceWorker' in navigator && document.querySelector('meta[name="sw-url"]')) {
        navigator.serviceWorker.register(document.querySelector('meta[name="sw-url"]').content).catch(() => {});
    }
})();
