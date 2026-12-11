'use strict';
const input=document.getElementById('login-password'), toggle=document.getElementById('password-toggle');
if(input&&toggle)toggle.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';toggle.textContent=show?'Ocultar':'Mostrar';toggle.setAttribute('aria-pressed',String(show));toggle.setAttribute('aria-label',show?'Ocultar senha':'Mostrar senha');});
