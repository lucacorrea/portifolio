/* Shared by the page and service worker. No authenticated HTML or CSRF is cached. */
(function (root) {
    'use strict';
    const DB = 'anexo-gps-pwa-v1', SLOT = 'route';
    function open() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB, 1);
            req.onupgradeneeded = () => req.result.createObjectStore('state');
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }
    async function change(fn) {
        const db = await open();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('state', 'readwrite');
            const store = tx.objectStore('state');
            const req = store.get(SLOT); let result;
            req.onsuccess = () => {
                try {
                    const decision = fn(req.result || null);
                    result = decision.result;
                    if (decision.remove) store.delete(SLOT);
                    else if (decision.value) store.put(decision.value, SLOT);
                } catch (e) { reject(e); tx.abort(); }
            };
            tx.oncomplete = () => { db.close(); resolve(result); };
            tx.onabort = tx.onerror = () => { db.close(); reject(tx.error || new Error('Falha no armazenamento local.')); };
        });
    }
    const get = () => change(old => ({result: old}));
    const create = record => change(old => { if (old) throw new Error('Já existe uma rota neste dispositivo.'); return {value: record, result: record}; });
    const save = record => change(old => {
        if (!old || old.id !== record.id || old.status !== 'active') throw new Error('A rota local foi alterada em outra janela.');
        return {value: record, result: record};
    });
    const clear = id => change(old => ({remove: !!old && old.id === id && old.status === 'pending'}));
    async function json(url, opts) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 30000);
        try {
            const response = await fetch(url, Object.assign({credentials: 'same-origin', cache: 'no-store', redirect: 'error', signal: controller.signal}, opts || {}));
            const data = await response.json();
            if (!response.ok || data.status !== 'success') {
                const e = new Error(data.message || 'Falha na sincronização.'); e.status = response.status; throw e;
            }
            return data;
        } finally { clearTimeout(timer); }
    }
    async function sync() {
        const record = await get();
        if (!record || record.status !== 'pending') return {state: record ? 'active' : 'empty'};
        const session = await json('./pwa-session.php');
        if (session.owner !== record.owner) { const e = new Error('Entre com a mesma conta que iniciou a rota.'); e.status = 403; throw e; }
        const result = await json('./save_route.php', {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':session.csrf}, body: JSON.stringify({client_route_id:record.id, owner:record.owner, solicitacao_id:record.requestId, distance:record.distance, duration:record.duration, path:record.path, finished_at:record.finishedAt})});
        if (!result.id) throw new Error('Servidor não confirmou a gravação.');
        await clear(record.id);
        return {state:'saved', id:result.id};
    }
    root.GpsStore = {get, create, save, sync};
})(typeof self !== 'undefined' ? self : window);
