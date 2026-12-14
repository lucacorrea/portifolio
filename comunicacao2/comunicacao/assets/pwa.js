'use strict';
(()=>{const base=new URL('../',document.currentScript.src);if(!document.querySelector('link[rel="manifest"]')){const l=document.createElement('link');l.rel='manifest';l.href=new URL('manifest.webmanifest',base).href;document.head.append(l)}
let deferred=null;const status=document.createElement('div');status.className='m08-connectivity';status.setAttribute('role','status');status.hidden=true;document.body.append(status);
const install=document.createElement('button');install.type='button';install.className='m08-install';install.textContent='Instalar SECOM';install.hidden=true;document.body.append(install);
function connection(){status.hidden=navigator.onLine;status.textContent='Sem conexão • interface local. Nenhum vídeo é enviado em segundo plano.'}
window.addEventListener('online',connection);window.addEventListener('offline',connection);connection();
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();deferred=e;install.hidden=false});
install.addEventListener('click',async()=>{if(!deferred)return;try{await deferred.prompt();await deferred.userChoice}finally{deferred=null;install.hidden=true}});
window.addEventListener('appinstalled',()=>{install.hidden=true;deferred=null});
if('serviceWorker'in navigator&&window.isSecureContext){navigator.serviceWorker.register(new URL('sw.js',base),{scope:base.pathname}).catch(()=>{console.warn('SECOM: cache offline indisponível neste navegador.')})}
})();
