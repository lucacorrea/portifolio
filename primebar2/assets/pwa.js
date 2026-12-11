/* PrimeGest V1.34 — instalação PWA. Sem acesso a dados comerciais. */
(() => {
  'use strict';
  let promptEvent = null;
  // Logout invalidates the offline catalog; drafts remain isolated per operator.
  document.addEventListener('submit',ev=>{if(!ev.target.querySelector('input[name=op][value=logout]'))return;if(ev.target.dataset.pgLogout==='1')return;ev.preventDefault();if(!navigator.onLine||document.getElementById('connection')?.classList.contains('bad')){alert(PGBrowser.ref('Conecte-se para encerrar a sessão com segurança.'));return;}const form=ev.target;(async()=>{try{const s=await PGBrowser.read();if(s.orders.some(o=>o.uid===s.owner&&!o.synced)||(s.tableDrafts||[]).some(o=>o.uid===s.owner&&!o.synced&&!o.rejected)){alert(PGBrowser.ref('Existem vendas offline pendentes. Sincronize antes de sair.'));return;}await PGBrowser.lock();PGOffline.disable();try{localStorage.setItem('primegest-session-change:'+new URL('.',location.href).pathname,String(Date.now()));}catch{}form.dataset.pgLogout='1';form.submit();}catch(e){if(confirm(PGBrowser.ref('Não foi possível consultar o banco local. Sair mesmo assim?'))){form.dataset.pgLogout='1';form.submit();}}})();});
  if(!document.getElementById('boot')||Number(JSON.parse(document.getElementById('boot')?.textContent||'{}').user?.must_change||0)){try{PGOffline.disable();}catch{};globalThis.PGBrowser?.lock?.().catch(()=>{});}
  const standalone = matchMedia('(display-mode: standalone)');
  const installed = () => standalone.matches || navigator.standalone === true;
  const sections = () => [...document.querySelectorAll('[data-pwa-install]')];
  function sync() { for (const section of sections()) section.hidden = installed(); }
  function showHelp(section, message) {
    const help = section.querySelector('[data-pwa-help]');
    help.textContent = message;
    help.hidden = false;
    section.querySelector('[data-pwa-button]').setAttribute('aria-expanded', 'true');
  }
  function instructions() {
    if (!window.isSecureContext) return 'Abra o PrimeGest pelo endereço HTTPS para instalar o aplicativo.';
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (ios) return 'No Safari, toque em Compartilhar e escolha Adicionar à Tela de Início. Se aparecer a opção Abrir como App, mantenha-a ativada.';
    if (/Android/i.test(navigator.userAgent)) return 'Abra o menu do navegador (⋮), escolha Instalar aplicativo ou Adicionar à tela inicial e confirme.';
    return 'No Chrome ou Edge, abra o menu do navegador e procure Instalar PrimeGest / Instalar este site como aplicativo. Se a opção não estiver disponível, atualize o navegador e confirme que está usando HTTPS.';
  }
  window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); promptEvent = event; sync(); });
  window.addEventListener('appinstalled', () => { promptEvent = null; for (const section of sections()) section.hidden = true; });
  standalone.addEventListener?.('change', sync);
  for (const section of sections()) {
    const button = section.querySelector('[data-pwa-button]');
    button.addEventListener('click', async () => {
      if (installed()) { sync(); return; }
      if (!promptEvent) { showHelp(section, instructions()); return; }
      const event = promptEvent; promptEvent = null; button.disabled = true;
      try {
        await event.prompt();
        const choice = await event.userChoice;
        if (choice.outcome === 'accepted') showHelp(section, 'Instalação solicitada. Confira o ícone PrimeGest na tela inicial ou na lista de aplicativos.');
        else showHelp(section, 'Instalação não concluída. Você pode tentar novamente pelo menu do navegador.');
      } catch { showHelp(section, instructions()); }
      finally { button.disabled = false; }
    });
  }
  sync();
  if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('./sw.js', {scope:'./',updateViaCache:'none'}).then(r=>r.update().catch(()=>{})).catch(() => {
      // A aplicação continua funcionando online mesmo sem service worker.
    });
  }
})();
