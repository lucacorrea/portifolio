/* PrimeGest V1.27 — rede obrigatória. Nunca armazena páginas, APIs ou vendas. */
'use strict';
self.addEventListener('install', event => { event.waitUntil(self.skipWaiting()); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET' || req.mode !== 'navigate') return;
  const url = new URL(req.url);
  const scope = new URL(self.registration.scope);
  if (url.origin !== scope.origin || url.search || ![scope.pathname, scope.pathname+'index.php'].includes(url.pathname)) return;
  // Somente a entrada do app recebe uma mensagem offline genérica. Nunca há cache de sessão.
  event.respondWith(fetch(req, {cache:'no-store'}).catch(() => new Response(`<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#242931"><title>PrimeGest — Sem conexão</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f6f8;color:#242931;font:16px system-ui,sans-serif}main{max-width:390px;margin:20px;padding:28px;background:#fff;border:1px solid #ddd;border-radius:18px}h1{font-size:24px}p{line-height:1.5}a{display:block;text-align:center;border-radius:9px;padding:13px;background:#8c642b;color:white;text-decoration:none;font-weight:bold}.mark{background:#d6b575;width:52px;height:52px;display:grid;place-items:center;border-radius:12px;font-size:28px;font-weight:bold}</style></head><body><main><div class="mark">P</div><h1>Sem conexão</h1><p>O PrimeGest precisa de internet para consultar o estoque, registrar vendas e confirmar retiradas.</p><p>Conecte-se à internet e tente novamente. Nenhuma operação é enviada por esta tela.</p><a href="./index.php">Tentar novamente</a></main></body></html>`, {status:503,headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store','X-Content-Type-Options':'nosniff','Content-Security-Policy':"default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'"}})));
});
