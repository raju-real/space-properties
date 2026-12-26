import { resolve } from "path";
// Minimal Chrome DevTools Protocol driver (headless Chrome): node cdp.mjs <steps.mjs> [arg]. Set CHROME below if Chrome is elsewhere.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PORT = 9333;
const profile = mkdtempSync(join(tmpdir(), 'cdp-'));
const proc = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`, '--window-size=1366,900', '--no-first-run', '--disable-gpu', 'about:blank'], { stdio: 'ignore' });

const sleep = ms => new Promise(r => setTimeout(r, ms));
let ws, id = 0; const pending = new Map(); const listeners = [];
async function connect() {
    for (let i = 0; i < 50; i++) {
        try {
            const list = await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json();
            const page = list.find(t => t.type === 'page');
            if (page) { ws = new WebSocket(page.webSocketDebuggerUrl); break; }
        } catch {}
        await sleep(200);
    }
    await new Promise(r => ws.addEventListener('open', r));
    ws.addEventListener('message', e => {
        const m = JSON.parse(e.data);
        if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
        else listeners.forEach(fn => fn(m));
    });
}
const send = (method, params = {}) => new Promise(res => { const i = ++id; pending.set(i, res); ws.send(JSON.stringify({ id: i, method, params })); });
const errors = [];
const api = {
    sleep,
    async goto(url) {
        const done = new Promise(r => { const fn = m => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(fn), 1); r(); } }; listeners.push(fn); });
        await send('Page.navigate', { url }); await done; await sleep(900);
    },
    async eval(expr) {
        const r = await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
        if (r.result.exceptionDetails) return 'EXC: ' + (r.result.exceptionDetails.exception?.description || r.result.exceptionDetails.text);
        return r.result.result.value;
    },
    async waitNav(fnExpr) {
        const done = new Promise(r => { const fn = m => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(fn), 1); r(); } }; listeners.push(fn); });
        await api.eval(fnExpr); await done; await sleep(900);
    },
    async setFile(selector, file) {
        const doc = await send("DOM.getDocument", { depth: 0 });
        const q = await send("DOM.querySelector", { nodeId: doc.result.root.nodeId, selector });
        await send("DOM.setFileInputFiles", { nodeId: q.result.nodeId, files: [resolve(file)] });
    },
    async shot(file) {
        const r = await send('Page.captureScreenshot', { format: 'png' });
        writeFileSync(file, Buffer.from(r.result.data, 'base64'));
    },
    async click(selector) {
        const box = await api.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); if (!el) return null; el.scrollIntoView({block:'center'}); const b = el.getBoundingClientRect(); return {x: b.x + b.width/2, y: b.y + b.height/2}; })()`);
        if (!box) throw new Error('no element ' + selector);
        for (const type of ['mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', { type, x: box.x, y: box.y, button: 'left', clickCount: 1 });
        await sleep(300);
    },
    async viewport(width, height, mobile = false) { await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile }); await sleep(300); },
    async hover(selector) { const box = await api.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); if (!el) return null; const b = el.getBoundingClientRect(); return {x: b.x + b.width/2, y: b.y + b.height/2}; })()`); if (!box) throw new Error('no element ' + selector); await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: box.x, y: box.y }); await sleep(350); },
    async center(sel, dx = 0, dy = 0) { return api.eval(`(() => { const el = document.querySelector(${JSON.stringify(sel)}); if (!el) return null; const b = el.getBoundingClientRect(); return {x: b.x + b.width/2 + ${dx}, y: b.y + b.height/2 + ${dy}}; })()`); },
    async drag(from, to, touch = false, dx = 0, dy = 0) {
        const a = await api.center(from), b = await api.center(to, dx, dy);
        if (!a || !b) throw new Error('drag target missing ' + from + ' / ' + to);
        const steps = 12;
        if (touch) {
            await send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: a.x, y: a.y }] });
            for (let i = 1; i <= steps; i++) { await send('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x: a.x + (b.x - a.x) * i / steps, y: a.y + (b.y - a.y) * i / steps }] }); await sleep(30); }
            await send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        } else {
            await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: a.x, y: a.y });
            await send('Input.dispatchMouseEvent', { type: 'mousePressed', x: a.x, y: a.y, button: 'left', buttons: 1, clickCount: 1 });
            for (let i = 1; i <= steps; i++) { await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: a.x + (b.x - a.x) * i / steps, y: a.y + (b.y - a.y) * i / steps, button: 'left', buttons: 1 }); await sleep(30); }
            await send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: b.x, y: b.y, button: 'left', buttons: 0, clickCount: 1 });
        }
        await sleep(900);
    },
    async touchMode(on) { await send('Emulation.setTouchEmulationEnabled', { enabled: on, maxTouchPoints: 5 }); },
    async type(text) { await send('Input.insertText', { text }); await sleep(300); },
    errors,
    send,
};

try {
    await connect();
    await send('Page.enable'); await send('Runtime.enable'); await send('Log.enable');
    listeners.push(m => {
        if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
        if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') errors.push(m.params.entry.text + ' ' + (m.params.entry.url || ''));
    });
    const steps = await import(pathToFileURL(process.argv[2]).href);
    await steps.default(api);
} catch (e) { console.error('FAILED', e); }
finally { try { ws.close(); } catch {} proc.kill(); }
