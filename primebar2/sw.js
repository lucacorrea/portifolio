/* V1.32 — cache apenas de arquivos públicos do modo de contingência. */
'use strict';
const scope=new URL(self.registration.scope),cacheName='primegest-offline-v132:'+scope.pathname;
const files=['offline.html','assets/offline.css?v=132','assets/offline-store.js?v=132','assets/offline-page.js?v=132','assets/pwa/icon-192.png','assets/pwa/icon-512.png','assets/pwa/icon-maskable-512.png','assets/pwa/apple-touch-icon.png','manifest.webmanifest'];
const urls=files.map(f=>new URL(f,scope).href);
self.addEventListener('install',event=>event.waitUntil((async()=>{const c=await caches.open(cacheName);await c.addAll(urls);await self.skipWaiting();})()));
self.addEventListener('activate',event=>event.waitUntil((async()=>{for(const key of await caches.keys())if(key.startsWith('primegest-offline-')&&key.endsWith(':'+scope.pathname)&&key!==cacheName)await caches.delete(key);await self.clients.claim();})()));
self.addEventListener('fetch',event=>{const req=event.request,url=new URL(req.url);if(req.method!=='GET'||url.origin!==scope.origin)return;if(urls.includes(url.href)){event.respondWith((async()=>{const c=await caches.open(cacheName);return await c.match(url.href)||fetch(req);})());return;}if(req.mode==='navigate'&&!url.search&&[scope.pathname,scope.pathname+'index.php'].includes(url.pathname)){event.respondWith((async()=>{try{return await fetch(req,{cache:'no-store'});}catch{const c=await caches.open(cacheName);return await c.match(new URL('offline.html',scope).href)||new Response('Sem conexão. Ref. PB-OFF-001',{status:503});}})());}});
