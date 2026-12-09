/* SECOM — modal compartilhada entre produção, acervo e suporte. Somente demonstração. */
window.SecomAccount=(()=>{
 let opener=null;
 function mount(c,title,desc,body,kind=''){
  if(c.overlay.hidden)opener=document.activeElement;
  c.overlay.hidden=false;
  c.overlay.innerHTML=`<section class="modal account-modal ${kind}" role="dialog" aria-modal="true" aria-labelledby="account-title"><header class="account-head"><div><h2 id="account-title">${c.esc(title)}</h2>${desc?`<p>${c.esc(desc)}</p>`:''}</div><button class="account-close" type="button" data-account="close" aria-label="Fechar">${c.icon('close')}</button></header><div class="account-body">${body}</div></section>`;
  document.body.style.overflow='hidden';
  const dialog=c.overlay.querySelector('.account-modal');
  dialog.addEventListener('click',e=>{const btn=e.target.closest('[data-account]');if(!btn)return;e.preventDefault();const action=btn.dataset.account;if(action==='close'){c.close();opener?.isConnected&&opener.focus()}else if(action==='logout')logout(c);else if(action==='confirm-logout'){c.close();c.onLogout()}else if(action==='password')password(c);else if(action==='back')open(c);else if(action.startsWith('switch:')){const key=action.slice(7);if(c.entries.some(x=>x.key===key)){c.close();c.switchTo(key)}}});
  dialog.addEventListener('keydown',e=>{if(e.key==='Tab'){const els=[...dialog.querySelectorAll('button:not(:disabled),input:not(:disabled)')];if(e.shiftKey&&document.activeElement===els[0]){e.preventDefault();els.at(-1)?.focus()}else if(!e.shiftKey&&document.activeElement===els.at(-1)){e.preventDefault();els[0]?.focus()}}});
  dialog.querySelector('button')?.focus();
  return dialog;
 }
 function row(c,key,name,desc,ic,kind='',active=false){return `<button type="button" class="account-row ${kind}${active?' current':''}" data-account="${c.esc(key)}"><span class="account-icon">${c.icon(ic)}</span><span class="account-label"><b>${c.esc(name)}</b><small>${c.esc(desc)}${active?' • Atual':''}</small></span><span class="account-chevron">${c.icon('chevron')}</span></button>`}
 function open(c){mount(c,'Trocar ambiente','Escolha um ambiente de demonstração do SECOM. Cada perfil possui seu próprio painel.',`<div class="account-list">${c.entries.map(x=>row(c,'switch:'+x.key,x.name,x.desc,x.icon,'',x.active)).join('')}</div><div class="account-separator"></div><div class="account-list">${row(c,'password','Alterar senha','Segurança da conta · demonstração','lock')}${row(c,'logout','Encerrar sessão','Voltar à tela de acesso','logout','danger')}</div>`,'account-switch-modal')}
 function logout(c){mount(c,'Encerrar sessão','',`<p class="account-message">Retornar à tela de acesso? Os registros salvos serão mantidos.</p><div class="account-actions"><button type="button" class="btn" data-account="close">${c.icon('close')}Cancelar</button><button type="button" class="btn danger" data-account="confirm-logout">${c.icon('logout')}Encerrar sessão</button></div>`,'account-logout-modal')}
 function password(c){const dialog=mount(c,'Alterar senha','Segurança da conta',`<p class="account-message">Simulação da futura tela de alteração. Use apenas uma senha fictícia; nenhuma credencial será armazenada.</p><form id="secom-demo-password"><div class="form-item"><label for="demo-password">Nova senha fictícia</label><input id="demo-password" class="field" type="password" required minlength="6" autocomplete="new-password"></div><div class="form-item"><label for="demo-confirm">Confirmar senha fictícia</label><input id="demo-confirm" class="field" type="password" required minlength="6" autocomplete="new-password"></div><p class="account-error" role="alert"></p><div class="account-actions"><button type="button" class="btn" data-account="back">Voltar</button><button type="submit" class="btn primary">Simular alteração</button></div></form>`);dialog.querySelector('form').addEventListener('submit',e=>{e.preventDefault();e.stopPropagation();if(dialog.querySelector('#demo-password').value!==dialog.querySelector('#demo-confirm').value){dialog.querySelector('.account-error').textContent='As senhas não coincidem.';return}c.close();c.toast('Alteração simulada. Nenhuma senha foi armazenada.')})}
 return {open,logout,password};
})();

/* M08: carregar PWA uma vez em todos os documentos, inclusive páginas legadas. */
(()=>{if(!document.currentScript?.src||document.querySelector('script[data-secom-pwa]'))return;const s=document.createElement('script');s.src=new URL('pwa.js',document.currentScript.src).href;s.dataset.secomPwa='1';s.defer=true;document.head.append(s)})();
