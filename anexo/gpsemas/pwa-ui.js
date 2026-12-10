(function(){
    'use strict';
    const $ = id => document.getElementById(id);
    const network = $('pwa-network'), queue = $('pwa-queue'), note = $('pwa-note'), install = $('pwa-install'), syncButton = $('pwa-sync');
    let prompt = null, registration = null, busy = false, previousPending = false;
    const standalone = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    function message(s) { if(note) note.textContent=s; }
    function online() { if(network) network.textContent=navigator.onLine?'Rede disponível':'Sem internet'; }
    async function refresh() {
        online();
        try {
            const record=await GpsStore.get();
            if(queue) queue.textContent=record ? (record.status==='pending'?'1 rota pendente':'Rota local em andamento') : 'Sem pendências';
            if(syncButton) syncButton.hidden=!(record && record.status==='pending');
            if(!record && previousPending) document.dispatchEvent(new CustomEvent('gps:sync-complete',{detail:{state:'empty'}}));
            previousPending=!!record && record.status==='pending';
            return record;
        } catch(e) { message('Armazenamento local indisponível. Não inicie uma rota.'); }
    }
    async function registerSync(){
        try { if(registration && registration.sync) await registration.sync.register('anexo-gps-sync'); } catch(e) { /* foreground fallback */ }
    }
    async function sync(){
        if(busy) return;
        busy=true; if(syncButton) syncButton.disabled=true;
        try {
            const record=await refresh();
            if(!record || record.status!=='pending') return;
            if(!navigator.onLine){ message('Rota protegida no dispositivo. Será enviada quando a rede voltar.'); await registerSync(); return; }
            const result=await GpsStore.sync();
            if(result.state==='saved') { message('Rota #'+result.id+' sincronizada com sucesso.'); document.dispatchEvent(new CustomEvent('gps:sync-complete',{detail:result})); }
            else if(result.state==='empty') document.dispatchEvent(new CustomEvent('gps:sync-complete',{detail:result}));
        } catch(e) { message('Rota permanece no dispositivo. '+(e.message || 'Não foi possível enviar.')); await registerSync(); }
        finally { busy=false; if(syncButton) syncButton.disabled=false; await refresh(); }
    }
    window.addEventListener('beforeinstallprompt',e=>{e.preventDefault(); prompt=e; if(install) install.hidden=standalone();});
    if(install){
        install.hidden=standalone();
        install.onclick=async()=>{
            if(prompt){ const p=prompt; prompt=null; await p.prompt(); const result=await p.userChoice; if(result.outcome==='accepted') install.hidden=true; }
            else if(/iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform==='MacIntel' && navigator.maxTouchPoints>1)) message('No Safari: toque em Compartilhar e em Adicionar à Tela de Início.');
            else message('No menu do navegador, escolha Instalar aplicativo ou Adicionar à tela inicial. Se não aparecer, atualize a página em HTTPS.');
        };
    }
    window.addEventListener('appinstalled',()=>{if(install)install.hidden=true;message('Aplicativo instalado.');});
    if(syncButton) syncButton.onclick=sync;
    window.addEventListener('online',sync); window.addEventListener('offline',online);
    window.addEventListener('focus',sync);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
    document.addEventListener('gps:local-change',()=>{refresh().then(record=>{if(record && record.status==='pending')registerSync();});});
    if('serviceWorker' in navigator && window.isSecureContext){
        navigator.serviceWorker.register('sw.js',{scope:'./',updateViaCache:'none'}).then(r=>{registration=r;return navigator.serviceWorker.ready;}).then(r=>{registration=r;sync();}).catch(()=>message('Não foi possível ativar o modo offline. Atualize a página.'));
        navigator.serviceWorker.addEventListener('message',e=>{if(e.data && e.data.type==='GPS_SYNC'){if(e.data.result.state==='saved'){message('Rota #'+e.data.result.id+' sincronizada com sucesso.');document.dispatchEvent(new CustomEvent('gps:sync-complete',{detail:e.data.result}));}refresh();}});
    }else message('Para instalar e usar offline, abra o GPS em HTTPS.');
    window.GpsPwa={sync,refresh,message};
    refresh().then(sync); setInterval(()=>{if(!document.hidden)sync();},30000);
})();
