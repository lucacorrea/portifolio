/* Validação isolada do manifesto e do comportamento do worker, sem acesso ao banco. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.join(__dirname,'..');
let count=0;const ok=(condition,label)=>{assert.ok(condition,label);console.log('OK:',label);count++;};
(async()=>{
 const m=JSON.parse(fs.readFileSync(path.join(root,'manifest.webmanifest')));
 const base=new URL('https://example.com/primebar/manifest.webmanifest');
 ok(m.display==='standalone'&&new URL(m.start_url,base).pathname==='/primebar/index.php'&&new URL(m.scope,base).pathname==='/primebar/','manifesto standalone com escopo relativo');
 for(const icon of m.icons){const b=fs.readFileSync(path.join(root,icon.src));const [w,h]=icon.sizes.split('x').map(Number);ok(b.readUInt32BE(16)===w&&b.readUInt32BE(20)===h,'PNG '+icon.sizes+' '+icon.purpose);}
 const events={};let fail=false,calls=0;
 const self={registration:{scope:'https://example.com/primebar/'},addEventListener:(k,f)=>events[k]=f,skipWaiting:async()=>{},clients:{claim:async()=>{}}};
 vm.runInNewContext(fs.readFileSync(path.join(root,'sw.js'),'utf8'),{self,URL,Response,fetch:async(r,opt)=>{calls++;assert.equal(opt.cache,'no-store');if(fail)throw Error('offline');return new Response('servidor');}});
 await new Promise(resolve=>events.install({waitUntil:p=>p.then(resolve)}));await new Promise(resolve=>events.activate({waitUntil:p=>p.then(resolve)}));
 function nav(url,method='GET',mode='navigate'){let p;events.fetch({request:{url,method,mode},respondWith:v=>p=v});return p;}
 ok(await (await nav('https://example.com/primebar/index.php')).text()==='servidor','navegação online usa servidor');
 fail=true;const offline=await nav('https://example.com/primebar/');ok(offline.status===503&&offline.headers.get('Cache-Control')==='no-store'&&(await offline.text()).includes('Sem conexão'),'offline genérico, sem cache');
 for(const [url,method,mode] of [['https://example.com/primebar/index.php?api=state','GET','navigate'],['https://example.com/primebar/index.php?api=action','POST','cors'],['https://example.com/primebar/index.php','POST','navigate'],['https://example.com/primebar/menu.php','GET','navigate'],['https://example.com/outro/index.php','GET','navigate'],['https://example.com/primebar/assets/system.js','GET','cors']])ok(!nav(url,method,mode),'não intercepta '+method+' '+url);
 ok(calls===2,'sem interceptação de operações e recursos');console.log(count+' verificações PWA aprovadas.');
})().catch(e=>{console.error(e);process.exitCode=1;});
