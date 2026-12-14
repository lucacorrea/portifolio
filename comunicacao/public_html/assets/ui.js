'use strict';
document.addEventListener('click',e=>{const b=e.target.closest('[data-dialog],[data-close]');if(!b)return;if(b.hasAttribute('data-close')){b.closest('dialog')?.close();return}const d=document.getElementById(b.dataset.dialog);if(!d||typeof d.showModal!=='function')return;for(const open of document.querySelectorAll('dialog[open]'))open.close();d.showModal()});

document.addEventListener('DOMContentLoaded',()=>{
 for(const f of document.querySelectorAll('form[data-restore]')){
  try{const v=JSON.parse(f.dataset.restore);for(const el of f.elements){const key=el.name==='team[]'?'team':el.name;if(!Object.hasOwn(v,key))continue;if(el.type==='checkbox')el.checked=Array.isArray(v[key])&&v[key].map(String).includes(el.value);else if(typeof v[key]==='string'){el.value=v[key];if(v[key]&&el.closest('details'))el.closest('details').open=true}}}catch{}
 }
 const syncOffice=()=>{for(const el of document.querySelectorAll('[data-office]')){const box=el.form.querySelector('[data-office-fields]');if(box)box.hidden=el.value!=='1'}};
 const syncTeam=()=>{for(const f of document.querySelectorAll('[data-plan]')){const count=f.querySelectorAll('input[name="team[]"]:checked').length;f.querySelector('[data-team-count]').textContent=count+' integrante(s) selecionado(s) · '+(count>=4?'mínimo atendido':'faltam '+(4-count));}};
 syncOffice();syncTeam();document.addEventListener('change',()=>{syncOffice();syncTeam()});
 const d=document.querySelector('dialog[data-auto-open]');if(d)d.showModal();
});
document.addEventListener('submit',e=>{if(e.target.dataset.confirm&&!confirm(e.target.dataset.confirm))e.preventDefault()});
document.addEventListener('click',e=>{if(e.target.closest('a,button,input,select,label'))return;const row=e.target.closest('tr[data-href]');if(row)location.href=row.dataset.href});

document.addEventListener('DOMContentLoaded',()=>{
 for(const b of document.querySelectorAll('[data-password-toggle]')){
  const input=document.getElementById(b.dataset.passwordToggle);
  if(!input||input.type!=='password')continue;
  b.hidden=false;
  b.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';b.textContent=show?'Ocultar':'Mostrar';b.setAttribute('aria-pressed',String(show));});
 }
});
// Whole user row opens actions; buttons retain native keyboard accessibility.
document.addEventListener('click',e=>{if(e.target.closest('a,button,input,select,label'))return;const row=e.target.closest('tr[data-user-dialog]');if(row)document.getElementById(row.dataset.userDialog)?.showModal()});
