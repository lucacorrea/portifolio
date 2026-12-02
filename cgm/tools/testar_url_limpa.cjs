// Teste unitário da navegação com History API simulada. Execute: node tools/testar_url_limpa.cjs
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const root=__dirname+'/..';const schema=JSON.parse(fs.readFileSync(root+'/config/modules.json'));
const source=fs.readFileSync(root+'/public/assets/app.js','utf8');
const code=source.slice(source.indexOf('function navigationScope()'),source.indexOf('function render()'));
const base='http://localhost/cgm/public/';let location=new URL(base+'index.php?page=backups');
const history={state:null,replaceState(state,_,path){this.state=state;context.location=new URL(path,context.location);}};
const context=vm.createContext({URL,URLSearchParams,location,history,boot:{navigationScope:'sessao-1'},actor:{id:1},role:'suporte',unit:'',page:'dashboard',view:'list',recordId:null,PAGES:schema.PAGES,NAV:schema.NAV,disabled:[],ctx:{readonly:false},permissions:{secretarias:{save:true}},db:{secretarias:[{id:'SEC-TESTE'}]},resetFilters(){},closeModal(){},render(){},window:{scrollTo(){}}});
const rules=source.slice(source.indexOf('const isSupport='),source.indexOf('const color='));
vm.runInContext(rules+'\n'+code,context);
const run=s=>vm.runInContext(s,context);
function check(module,view='list'){assert.equal(context.location.href,base);assert.equal(context.page,module);assert.equal(context.view,view);}
function reload(){context.page='dashboard';context.view='list';context.recordId=null;run('restoreURL()');}
reload();check('backups');reload();check('backups');
run("go('secretarias','create')");check('secretarias','create');reload();check('secretarias','create');
run("go('secretarias','detail','SEC-TESTE')");check('secretarias','detail');reload();check('secretarias','detail');
run("go('secretarias','edit','SEC-TESTE')");check('secretarias','edit');reload();check('secretarias','edit');
context.db.secretarias=[];reload();check('secretarias');
context.location=new URL(base+'index.php?page=backups&view=edit&id=INVALID&other=x#old');reload();check('backups');
context.boot.navigationScope='sessao-2';reload();check('dashboard');
let count=0;for(const role of Object.keys(schema.NAV)){context.role=role;context.location=new URL(base+'index.php?page=backups');reload();if(role!=='suporte')check('dashboard');for(const [,ids] of schema.NAV[role])for(const id of ids){run(`go(${JSON.stringify(id)})`);check(id);reload();check(id);count++;}}
console.log(`${count} rotas dos quatro perfis; restauração, cadastro, edição, detalhes, registro ausente, sessão alterada e links antigos: OK (History API simulada).`);

context.ctx.actor_role='suporte';context.actor.role='suporte';
const all=[...new Set(Object.values(schema.NAV).flatMap(groups=>groups.flatMap(g=>g[1])))];
for(const role of Object.keys(schema.NAV)){context.role=role;context.disabled=Object.keys(schema.PAGES);for(const id of all){run(`go(${JSON.stringify(id)})`);check(id);reload();check(id);}}
console.log(`${all.length*4} acessos de suporte em quatro ambientes, inclusive módulos desativados: OK.`);
