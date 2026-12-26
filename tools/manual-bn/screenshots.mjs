// Usage (from this folder, CRM running on localhost, demo data loaded): node cdp.mjs screenshots.mjs [page-prefix]  then  node cdp.mjs pdf.mjs
// Screenshots for the Bangla user manual (docs/manual-bn/img). Run: node cdp.mjs screenshots.mjs [only-prefix]
import { writeFileSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
const B = 'http://localhost/space-properties';
const OUT = fileURLToPath(new URL('../../docs/manual-bn/img/', import.meta.url));
mkdirSync(OUT, { recursive: true });
const ONLY = process.argv[3] || '';

const MARK_FN = `function (list) {
  document.querySelectorAll('.mm-mark').forEach(e => e.remove());
  document.querySelectorAll('.tooltip').forEach(e => e.remove());
  const BN = '০১২৩৪৫৬৭৮৯', bn = n => String(n).replace(/\\d/g, d => BN[d]);
  const missing = [];
  list.forEach((it, i) => {
    const [sel, nth] = Array.isArray(it) ? it : [it, 0];
    const el = document.querySelectorAll(sel)[nth || 0];
    if (!el) { missing.push(sel); return; }
    const r = el.getBoundingClientRect();
    if (!r.width && !r.height) { missing.push(sel + ' (hidden)'); return; }
    const x = r.left + scrollX, y = r.top + scrollY;
    const box = document.createElement('div');
    box.className = 'mm-mark';
    box.style.cssText = 'position:absolute;z-index:99998;pointer-events:none;border:3px solid #e63946;border-radius:9px;box-shadow:0 0 0 3px rgba(230,57,70,.18);'
      + 'left:' + (x - 4) + 'px;top:' + (y - 4) + 'px;width:' + (r.width + 8) + 'px;height:' + (r.height + 8) + 'px';
    const b = document.createElement('div');
    b.className = 'mm-mark';
    b.textContent = bn(i + 1);
    b.style.cssText = 'position:absolute;z-index:99999;pointer-events:none;width:30px;height:30px;border-radius:50%;background:#e63946;color:#fff;font:700 17px/30px "Hind Siliguri","Nirmala UI",sans-serif;text-align:center;box-shadow:0 3px 8px rgba(0,0,0,.35);border:2px solid #fff;'
      + 'left:' + Math.max(2, x - 16) + 'px;top:' + Math.max(2, y - 16) + 'px';
    document.body.append(box, b);
  });
  return missing;
}`;

export default async function (p) {
    const made = [];
    const W = 1440, H = 900;
    await p.viewport(W, H);
    const want = name => !ONLY || name.startsWith(ONLY);

    async function mark(list) {
        const miss = await p.eval(`(${MARK_FN})(${JSON.stringify(list)})`);
        if (Array.isArray(miss) && miss.length) console.log('   missing marks:', miss.join(' | '));
    }
    async function clean() { await p.eval(`document.querySelectorAll('.mm-mark, .tooltip').forEach(e => e.remove())`); }
    async function cap(name, clip) {
        const params = { format: 'jpeg', quality: 82 };
        if (clip) { params.clip = { x: Math.round(clip.x), y: Math.round(clip.y), width: Math.round(clip.width), height: Math.round(clip.height), scale: 1 }; params.captureBeyondViewport = true; }
        const r = await p.send('Page.captureScreenshot', params);
        writeFileSync(OUT + name + '.jpg', Buffer.from(r.result.data, 'base64'));
        made.push(name);
    }
    async function rectOf(sel, pad = 0) {
        return p.eval(`(() => { const e = document.querySelector(${JSON.stringify(sel)}); if (!e) return null; const r = e.getBoundingClientRect(); return { x: Math.max(0, r.left + scrollX - ${pad}), y: Math.max(0, r.top + scrollY - ${pad}), width: r.width + ${pad * 2}, height: r.height + ${pad * 2} }; })()`);
    }
    // main content area, split into parts of at most maxH px, cut at section / card tops
    async function capContent(name, maxParts = 3, maxH = 1000) {
        const info = await p.eval(`(() => {
            const m = document.querySelector('.app-content') || document.querySelector('main') || document.body;
            const r = m.getBoundingClientRect(); const top = r.top + scrollY;
            const cuts = [...m.querySelectorAll('.form-section, .card, .row > [class*=col-] > .card, h5, .table-responsive, .page-head')]
              .map(e => Math.round(e.getBoundingClientRect().top + scrollY)).filter(y => y > top + 50).sort((a, b) => a - b);
            const sticky = m.querySelector('.form-actions, .sticky-actions');
            return { x: r.left + scrollX, y: top, width: r.width, height: m.scrollHeight || r.height, cuts };
        })()`);
        if (!info) return;
        const end = info.y + info.height;
        let start = info.y, part = 1;
        while (start < end - 20 && part <= maxParts) {
            let stop = Math.min(end, start + maxH);
            if (stop < end) {
                const c = info.cuts.filter(y => y > start + 350 && y <= start + maxH).pop();
                if (c) stop = c - 10;
            }
            await cap(maxParts === 1 ? name : `${name}-${part}`, { x: info.x, y: start, width: info.width, height: stop - start });
            start = stop; part++;
        }
    }
    async function firstLink(listUrl, re) {
        await p.goto(B + listUrl);
        return p.eval(`(() => { const re = new RegExp(${JSON.stringify(re)}); const a = [...document.querySelectorAll('main a[href], .app-content a[href]')].find(a => re.test(a.getAttribute('href'))); return a ? a.href : null; })()`);
    }
    const listMarks = ['.page-head .btn-primary', '.status-tabs', '.filter-bar, form.card, .card form', ['table tbody tr td:last-child', 0]];
    const formMarks = n => Array.from({ length: n }, (_, i) => ['.app-content .form-section', i]);

    // ---------- 1. login (guest, Bangla) ----------
    await p.goto(B + '/language/bn');
    await p.goto(B + '/login');
    if (want('01')) { await mark(['input[name=username]', 'input[name=password]', 'form button[type=submit], form .btn-primary']); await cap('01-login'); }
    await p.waitNav(`(() => { document.querySelector('[name=username]').value='admin'; document.querySelector('[name=password]').value='Admin@123'; document.querySelector('form').submit(); })()`);
    console.log('lang:', await p.eval(`document.documentElement.lang`));
    if ((await p.eval(`document.documentElement.lang`)) !== 'bn') { await p.goto(B + '/language/bn'); await p.goto(B + '/admin'); }

    // ---------- 2. dashboard, header, menus ----------
    if (want('02')) {
        await p.goto(B + '/admin'); await p.sleep(600);
        await mark(['.app-sidebar', '.app-header', '.page-head', ['.stat-card', 0]]);
        await cap('02-dashboard');
        await clean(); await capContent('02-dashboard-full', 3, 1100);
    }
    if (want('03')) {
        await p.goto(B + '/admin');
        await mark(['.sidebar-collapse-btn', '.app-header .search', '.quick-actions a[href*="follow-ups"]', '.quick-actions a[href*="calendar"]', '.quick-actions a[href*="requirements/create"]',
            '.msg-dropdown > button', '.quick-actions a[target=_blank]', '.quick-actions > .hover-dropdown:not(.msg-dropdown) > button', '.lang-dropdown > button', '.notif-dropdown:not(.msg-dropdown) > button',
            '.app-header .ms-auto > .profile-dropdown:last-child > button']);
        const hr = await rectOf('.app-header');
        await cap('03-header', { x: hr.x, y: 0, width: hr.width, height: hr.height + 18 });
        await clean();
        for (const [nm, sel] of [['04-quickadd', '.quick-actions > .hover-dropdown:not(.msg-dropdown) > button'], ['04-bell', '.notif-dropdown:not(.msg-dropdown) > button'], ['04-messages', '.msg-dropdown > button'], ['04-profile', '.app-header .ms-auto > .profile-dropdown:last-child > button'], ['04-language', '.lang-dropdown > button']]) {
            await p.hover('main'); await p.sleep(350);
            await p.hover(sel); await p.sleep(500);
            const box = await p.eval(`(() => { const m = [...document.querySelectorAll('.dropdown-menu.show')].pop(); const b = document.querySelector(${JSON.stringify(sel)}); if (!m) return null; const r = m.getBoundingClientRect(), q = b.getBoundingClientRect(); const x = Math.min(r.left, q.left) - 20, y = 0; return { x: Math.max(0, x), y, width: Math.max(r.right, q.right) - Math.max(0, x) + 20, height: r.bottom + 20 }; })()`);
            if (box) await cap(nm, box); else console.log('   no menu for', nm);
        }
        await p.hover('main'); await p.sleep(300);
        // sidebar with the Properties group open
        await p.goto(B + '/admin/properties');
        const sr = await rectOf('.app-sidebar');
        await cap('05-sidebar', { x: 0, y: 0, width: sr.width, height: Math.min(900, sr.height) });
    }

    // ---------- 3. module pages ----------
    const pages = [
        ['10-calendar', '/admin/calendar', 'view'],
        ['11-properties', '/admin/properties', 'list'],
        ['12-property-form', '/admin/properties/create', 'form', 8],
        ['13-property-show', ['/admin/properties', '/admin/properties/[a-z0-9]{8,}$'], 'page', 2],
        ['14-website-order', '/admin/website-order', 'view'],
        ['15-property-types', '/admin/dropdown-options?list=property_types', 'view'],
        ['20-requirements', '/admin/requirements', 'list'],
        ['21-requirement-form', '/admin/requirements/create', 'form', 6],
        ['22-requirement-show', ['/admin/requirements', '/admin/requirements/[a-z0-9]{8,}$'], 'page', 2],
        ['23-clients', '/admin/clients', 'list'],
        ['24-client-form', '/admin/clients/create', 'form', 4],
        ['25-client-show', ['/admin/clients', '/admin/clients/[a-z0-9]{8,}$'], 'page', 1],
        ['30-inquiries', '/admin/inquiries', 'list'],
        ['31-inquiry-form', '/admin/inquiries/create', 'form', 5],
        ['32-messages', '/admin/messages', 'list'],
        ['33-message-show', ['/admin/messages', '/admin/messages/[a-z0-9]{8,}$'], 'page', 1],
        ['34-leads', '/admin/leads', 'list'],
        ['35-lead-board', '/admin/leads-board', 'view'],
        ['36-lead-form', '/admin/leads/create', 'form', 4],
        ['37-lead-show', ['/admin/leads', '/admin/leads/[a-z0-9]{8,}$'], 'page', 1],
        ['38-followups', '/admin/follow-ups', 'list'],
        ['39-followup-form', '/admin/follow-ups/create', 'form', 3],
        ['40-site-visits', '/admin/site-visits', 'list'],
        ['41-site-visit-form', '/admin/site-visits/create', 'form', 3],
        ['50-bookings', '/admin/bookings', 'list'],
        ['51-booking-form', '/admin/bookings/create', 'form', 5],
        ['52-booking-show', ['/admin/bookings', '/admin/bookings/[a-z0-9]{8,}$'], 'page', 2],
        ['53-payments', '/admin/payments', 'list'],
        ['54-commissions', '/admin/commissions', 'list'],
        ['55-expenses', '/admin/expenses', 'list'],
        ['56-accounts', '/admin/accounts', 'view'],
        ['60-rentals', '/admin/rentals', 'list'],
        ['61-rental-form', '/admin/rentals/create', 'form', 4],
        ['62-rental-show', ['/admin/rentals', '/admin/rentals/[a-z0-9]{8,}$'], 'page', 2],
        ['63-maintenance', '/admin/maintenance', 'list'],
        ['64-land-leases', '/admin/land-leases', 'list'],
        ['65-land-form', '/admin/land-leases/create', 'form', 4],
        ['66-land-show', ['/admin/land-leases', '/admin/land-leases/[a-z]{10}$'], 'page', 2],
        ['67-land-collection', '/admin/land-rent', 'view'],
        ['68-land-due-report', '/admin/land-reports/dues', 'view'],
        ['69-land-collection-report', '/admin/land-reports/collections', 'view'],
        ['16-land-property', ['/admin/land-leases', '/admin/properties/[a-z0-9]{8,}$'], 'page', 2],
        ['70-buildings', '/admin/buildings', 'list'],
        ['71-building-form', '/admin/buildings/create', 'form', 4],
        ['72-building-show', ['/admin/buildings', '/admin/buildings/[a-z0-9]{8,}$'], 'page', 2],
        ['73-units', '/admin/building-units', 'list'],
        ['74-unit-form', '/admin/building-units/create', 'form', 4],
        ['75-tenants', '/admin/tenants', 'list'],
        ['76-tenant-form', '/admin/tenants/create', 'form', 6],
        ['77-agreements', '/admin/agreements', 'list'],
        ['78-agreement-form', '/admin/agreements/create', 'form', 6],
        ['79-collection', '/admin/rent-collection', 'view'],
        ['80-due-report', '/admin/building-reports/dues', 'view'],
        ['81-collection-report', '/admin/building-reports/collections', 'view'],
        ['82-reports', '/admin/reports', 'view'],
        ['85-staff', '/admin/staff', 'list'],
        ['86-staff-form', '/admin/staff/create', 'form', 4],
        ['87-login-history', '/admin/login-history', 'view'],
        ['88-activity-log', '/admin/activity-logs', 'view'],
        ['90-settings-site', '/admin/settings?t=1#site', 'page', 2],
        ['91-settings-header', '/admin/settings?t=2#website', 'page', 2],
        ['92-settings-content', '/admin/settings?t=3#content', 'page', 3],
        ['93-settings-permissions', '/admin/settings?t=4#permissions', 'page', 2],
        ['94-dropdown-options', '/admin/dropdown-options', 'view'],
        ['95-cache', '/admin/system-cache', 'view'],
        ['96-backups', '/admin/backups', 'view'],
        ['97-recycle', '/admin/recycle-bin', 'view'],
        ['98-profile', '/admin/profile', 'page', 2],
    ];
    for (const [name, url, kind, n] of pages) {
        if (!want(name.slice(0, 2)) && !want(name)) continue;
        let target = url;
        if (Array.isArray(url)) { target = await firstLink(url[0], url[1]); if (!target) { console.log('   no link for', name); continue; } }
        else target = B + url;
        await p.goto(target); await p.sleep(500);
        console.log(name);
        if (kind === 'list') { await mark(listMarks); await cap(name); }
        else if (kind === 'view') { await cap(name); }
        else if (kind === 'form') { await mark(formMarks(n)); await capContent(name, 3, 1000); }
        else { await capContent(name, n, 1000); }
        await clean();
        if (name === '67-land-collection') {
            const ok = await p.eval(`(() => { const b = document.querySelector('[data-collect]'); if (!b) return false; b.click(); return true; })()`);
            if (ok) { await p.sleep(800); await cap('67b-land-collect'); await p.eval(`bootstrap.Modal.getInstance(document.getElementById('collectModal'))?.hide()`); }
        }
        if (name === '38-followups') {
            const ok = await p.eval(`(() => { const b = document.querySelector('table [data-bs-toggle="modal"]'); if (!b) return false; b.click(); return true; })()`);
            if (ok) { await p.sleep(700); await cap('38b-followup-complete'); }
        }
    }

    // ---------- 4. phone ----------
    if (want('99')) {
        await p.viewport(390, 844, true);
        await p.goto(B + '/admin'); await p.sleep(500);
        await cap('99-mobile-dashboard');
        await p.eval(`document.body.classList.add('sidebar-open')`); await p.sleep(500);
        await cap('99-mobile-menu');
        await p.viewport(W, H);
    }

    // ---------- 5. public website ----------
    if (want('W')) {
        await p.viewport(W, H);
        await p.goto(B + '/'); await p.sleep(2500); await cap('W1-site-home');
        await p.goto(B + '/listings'); await p.sleep(1200); await cap('W2-site-listings');
        const prop = await p.eval(`(() => { const a = [...document.querySelectorAll('a[href]')].find(a => /\\/(property|properties)\\/[^/]+$/.test(a.getAttribute('href')) && !/listings/.test(a.getAttribute('href'))); return a ? a.href : null; })()`);
        if (prop) { await p.goto(prop); await p.sleep(1500); await cap('W3-site-property'); } else console.log('   no site property link');
        await p.goto(B + '/contact-us'); await p.sleep(800);
        const fr = await rectOf('#c_name', 0);
        await p.eval(`window.scrollTo(0, ${fr ? Math.max(0, fr.y - 330) : 600})`); await p.sleep(900);
        await cap('W4-site-contact');
    }
    console.log('made', made.length, 'errors', JSON.stringify(p.errors.slice(0, 5)));
}
