'use strict';
document.addEventListener('click',e=>{const b=e.target.closest('[data-dialog],[data-close]');if(!b)return;if(b.hasAttribute('data-close')){b.closest('dialog')?.close();return}const d=document.getElementById(b.dataset.dialog);if(!d||typeof d.showModal!=='function')return;for(const open of document.querySelectorAll('dialog[open]'))open.close();d.showModal()});
