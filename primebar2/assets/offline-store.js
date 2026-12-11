/* Local drafts only. No credentials, customer data, or authoritative financial records. */
'use strict';
(function(root){
 const base='primegest.offline.v130:'+new URL('.',root.location.href).pathname+':';
 const get=k=>{try{return JSON.parse(root.localStorage.getItem(base+k)||'null');}catch{return null;}};
 const set=(k,v)=>{if(v===null)root.localStorage.removeItem(base+k);else root.localStorage.setItem(base+k,JSON.stringify(v));};
 const ref=(msg,code='PB-WEB')=>{msg=String(msg||'Falha na operação.');if(/\(Ref\. [^)]+\)/.test(msg))return msg;let hash=2166136261;for(const c of msg)hash=Math.imul(hash^c.charCodeAt(0),16777619);return msg+' (Ref. '+code+'-'+(hash>>>0).toString(16).toUpperCase().padStart(8,'0')+')';};
 const owner=()=>get('enabled');
 const catalog=()=>{const c=get('catalog');return c&&String(c.uid)===String(owner())&&Date.now()-c.at<12*60*60*1000?c:null;};
 const list=uid=>{const q=get('drafts:'+uid);return Array.isArray(q)?q:[];};
 const write=(uid,q)=>set('drafts:'+uid,q);
 const save=(uid,d)=>{const q=list(uid);if(q.length>=100)throw Error(ref('Limite de 100 pedidos locais. Sincronize antes de continuar.','PB-OFF'));if(q.some(x=>x.request===d.request))throw Error(ref('Pedido local já existe.','PB-OFF'));write(uid,[...q,d]);return d;};
 const change=(uid,id,fn)=>{const q=list(uid),i=q.findIndex(x=>x.request===id);if(i<0)throw Error(ref('Pedido local não encontrado.','PB-OFF'));const next=fn(q[i]);if(next===null)q.splice(i,1);else q[i]=next;write(uid,q);};
 const uuid=()=>root.crypto.randomUUID?root.crypto.randomUUID():Array.from(root.crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('').replace(/^(........)(....)(....)(....)(............)$/,'$1-$2-$3-$4-$5');
 const update=(uid,state)=>{if(String(owner())!==String(uid))return;const products=state.products.filter(p=>Number(p.active)&&Number(p.stock)>0).map(p=>({id:Number(p.id),name:String(p.name),category:String(p.category),barcode:String(p.barcode||''),price:Number(p.price_cents),stock:Number(p.stock)}));const shifts=Object.fromEntries(Object.entries(state.shifts||{}).filter(([k,s])=>['1','2'].includes(k)&&s?.id).map(([k,s])=>[k,Number(s.id)]));set('catalog',{uid:String(uid),at:Date.now(),products,shifts});};
 root.PGOffline={ref,owner,catalog,list,save,change,uuid,update,enable(uid){set('catalog',null);set('enabled',String(uid));},disable(){set('catalog',null);set('enabled',null);}};
})(globalThis);
