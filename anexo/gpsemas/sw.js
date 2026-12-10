importScripts('./pwa-store.js');
const CACHE_NAME = 'anexo-gps-static-v3';
const ASSETS = ['./offline.html','./style.css','./pwa.css','./script.js','./pwa-store.js','./pwa-ui.js','./manifest.json','./icons/icon-192.png','./icons/icon-512.png','./icons/maskable-512.png'].map(p => new URL(p,self.location.href).href);
self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k === 'semas-gps-v1' || (k.startsWith('anexo-gps-static-') && k !== CACHE_NAME)).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
    const request = event.request, url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (request.mode === 'navigate' && url.pathname.startsWith(new URL('./',self.location.href).pathname)) {
        event.respondWith(fetch(request).catch(() => caches.match(new URL('./offline.html',self.location.href).href)));
        return;
    }
    const key = url.origin + url.pathname;
    if (!ASSETS.includes(key)) return;
    event.respondWith(fetch(request).then(response => response.ok ? response : caches.match(key).then(cached => cached || response)).catch(() => caches.match(key).then(response => response || Response.error())));
});
self.addEventListener('sync', event => {
    if (event.tag !== 'anexo-gps-sync') return;
    event.waitUntil(GpsStore.sync().then(async result => {
        const clients = await self.clients.matchAll({type:'window',includeUncontrolled:true});
        clients.forEach(client => client.postMessage({type:'GPS_SYNC',result}));
    }).catch(error => {
        // Session errors require a fresh login; keep the queue for the next app opening.
        if (![401,403,419,422,404,409].includes(error.status)) throw error;
    }));
});
