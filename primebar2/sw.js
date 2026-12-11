/* V1.33 — cache apenas de arquivos públicos do modo de contingência. */
'use strict';
importScripts('assets/browser-offline.js?v=133');
const scope=new URL(self.registration.scope),cacheName='primegest-offline-v133:'+scope.pathname;
const files=['offline.html','assets/offline.css?v=133','assets/offline-store.js?v=130','assets/browser-offline.js?v=133','assets/offline-barcode.js?v=133','assets/offline-paid-page.js?v=133','assets/pwa/icon-192.png','assets/pwa/icon-512.png','assets/pwa/icon-maskable-512.png','assets/pwa/apple-touch-icon.png','manifest.webmanifest'];
const urls=files.map(f=>new URL(f,scope).href);
self.addEventListener('install',event=>event.waitUntil((async()=>{const c=await caches.open(cacheName);await c.addAll(urls);await self.skipWaiting();})()));
self.addEventListener('activate',event=>event.waitUntil((async()=>{for(const key of await caches.keys())if(key.startsWith('primegest-offline-')&&key.endsWith(':'+scope.pathname)&&key!==cacheName)await caches.delete(key);await self.clients.claim();})()));
self.addEventListener('fetch',event=>{const req=event.request,url=new URL(req.url);if(req.method!=='GET'||url.origin!==scope.origin)return;if(urls.includes(url.href)){event.respondWith((async()=>{const c=await caches.open(cacheName);return await c.match(url.href)||fetch(req);})());return;}if(req.mode==='navigate'&&!url.search&&[scope.pathname,scope.pathname+'index.php',scope.pathname+'offline.html'].includes(url.pathname)){event.respondWith((async()=>{try{const r=await fetch(req,{cache:'no-store',signal:typeof AbortSignal.timeout==='function'?AbortSignal.timeout(8000):undefined});if(r.status>=500)throw Error('Servidor indisponível');return r;}catch{const c=await caches.open(cacheName);return await c.match(new URL('offline.html',scope).href)||new Response('Sem conexão. Ref. PB-OFF-001',{status:503});}})());}});

// Background Sync is optional; the online/open-app loop is always available.
self.addEventListener('sync',event=>{if(event.tag!=='primegest-paid-v133')return;event.waitUntil((async()=>{const s=await self.PGBrowser.read();if(s.owner)await self.PGBrowser.sync(s.owner);})());});
