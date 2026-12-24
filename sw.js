/* Minimal service worker: makes the CRM installable as an app and caches static assets.
   CRM pages always come from the server (network-first) so data is never stale. */
const CACHE = 'spm-static-v1';
const ASSETS = [
    'assets/css/app.css', 'assets/js/app.js',
    'assets/vendor/bootstrap/bootstrap.min.css', 'assets/vendor/bootstrap/bootstrap.bundle.min.js',
    'assets/vendor/bootstrap-icons/bootstrap-icons.min.css', 'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2',
    'assets/img/icon-192.png'
];
self.addEventListener('install', e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
    const url = new URL(e.request.url);
    if (e.request.method !== 'GET' || url.origin !== location.origin) return;
    if (url.pathname.includes('/assets/')) {
        e.respondWith(caches.match(e.request).then(hit => hit || fetch(e.request).then(res => {
            const copy = res.clone();
            caches.open(CACHE).then(c => c.put(e.request, copy));
            return res;
        })));
    }
});
