const CACHE_NAME = 'anexo-gps-static-v2';
const ASSETS = ['./style.css', './script.js'].map(path => new URL(path, self.location.href).href);
self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS)));
    self.skipWaiting();
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key === 'semas-gps-v1' || (key.startsWith('anexo-gps-static-') && key !== CACHE_NAME)).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (!ASSETS.includes(url.origin + url.pathname)) return;
    event.respondWith(fetch(event.request).catch(() => caches.match(url.origin + url.pathname).then(response => response || Response.error())));
});
