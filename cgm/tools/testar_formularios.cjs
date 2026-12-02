// Teste local de renderização e envio: API simulada, sem persistência real.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),cp=require('node:child_process');
const root=__dirname+'/..',schema=JSON.parse(fs.readFileSync(root+'/config/modules.json'));
const matrix=JSON.parse(cp.execFileSync('php',[root+'/tools/testar_formularios.php'],{encoding:'utf8'}));
const appjs=fs.readFileSync(root+'/public/assets/app.js','utf8');
let sent=[],form=null,values={},password='',lastNav=null,fail=false;
const button={disabled:false,isConnected:true};
const document={querySelector(sel){if(sel==='#recordForm')return form;if(sel==='#attachment')return {files:[]};if(sel==='#initialPassword')return {value:password};return null;},querySelectorAll(){return []},getElementById(){return null},body:{classList:{toggle(){}}},activeElement:button};
const context=vm.createContext({document,window:{CGM_BOOT:{csrf:'csrf-test'}},console,FormData:class{*[Symbol.iterator](){yield*Object.entries(values)}},fetch:async(url,opt)=>{assert.equal(url,'api.php');assert.equal(opt.headers['X-CSRF-Token'],'csrf-test');const body=JSON.parse(opt.body);sent.push(body);return {ok:!fail,status:fail?400:200,json:async()=>fail?{error:'Campo inválido'}:{id:'QA-1'}}},location:{protocol:'file:'},setTimeout,clearTimeout});
vm.runInContext(fs.readFileSync(root+'/public/assets/data.js','utf8')+'\n'+appjs.slice(0,appjs.indexOf("document.addEventListener('click'")),context);
const run=s=>vm.runInContext(s,context);context.navSpy=(...a)=>lastNav=a;context.toastSpy=()=>{};run('go=navSpy;toast=toastSpy');
async function main(){let seen=new Set(),cases=0;
for(const [key,perms] of Object.entries(matrix)){
 const [actorRole,role=actorRole]=key.split(':');context.testRole=role;context.testActor=actorRole;context.testPerms=perms;
 run("role=testRole;unit='Secretaria de teste';ctx={role,readonly:false,actor_role:testActor};permissions=testPerms;ORGS.splice(0,ORGS.length,'Secretaria de teste');actor={id:1,role:testActor,name:'Usuário QA'};db={};");
 for(const [m,p] of Object.entries(schema.PAGES)){
  if(!perms[m].save)continue;seen.add(m);cases++;
  context.testModule=m;run("page=testModule;view='create';recordId=null;");
  assert.match(run('listPage()'),/data-act="create"/);const html=run('recordForm()');assert.match(html,/id="recordForm"/);
  values={notes:'Observações QA'};for(const c of p.columns.filter(x=>x.key!=='id')){assert.ok(html.includes(`name="${c.key}"`),`${m}.${c.key}`);values[c.key]=c.type==='org'?'Secretaria de teste':c.type==='email'?'qa@example.invalid':c.type==='date'?'2026-12-02':c.type==='number'?3:c.type==='money'?'10.20':c.type==='select'?(c.key==='status'?p.statuses[0]:c.options[0]):'QA';}
  if(m==='achados')for(let i=0;i<4;i++){assert.ok(html.includes(`name="ach${i}"`));values['ach'+i]='QA';}
  password=m==='usuarios'?'QA#Senha123':'';form={querySelector:()=>button};run('bindPage()');const before=sent.length;await form.onsubmit({preventDefault(){}});assert.equal(sent.length,before+1);assert.equal(sent.at(-1).module,m);assert.equal(sent.at(-1).op,'save');assert.deepEqual(sent.at(-1).data,values);assert.equal(sent.at(-1).password,password);assert.deepEqual(lastNav,[m,'detail','QA-1']);assert.equal(button.disabled,false);
  // Falha HTTP deve preservar formulário e não navegar como se tivesse gravado.
  fail=true;lastNav=null;await form.onsubmit({preventDefault(){}});assert.equal(lastNav,null);assert.equal(button.disabled,false);fail=false;
 }
}
assert.equal(seen.size,30);console.log(`${seen.size} formulários distintos; ${cases} combinações módulo/perfil; campos, POST, CSRF, sucesso e erro simulados: OK.`);
}
main().catch(e=>{console.error(e);process.exitCode=1});
