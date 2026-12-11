"""Smoke tests using a temporary PDO double and mocked browser responses. Never uses live MySQL."""
import tempfile, pathlib, shutil, subprocess, re, time, socket, urllib.request, urllib.error, json, os, requests
from playwright.sync_api import sync_playwright
SRC=pathlib.Path(__file__).resolve().parent.parent
HASH=re.search(r"'(\$argon2id[^']+)'",(SRC/'database/primebar.sql').read_text()).group(1)
FIXTURE='''<?php
class DemoStatement extends PDOStatement {
 private array $data=[]; public function __construct(private string $sql){}
 public function execute(?array $p=null):bool {
 $p??=[];$s=$this->sql;$u=['id'=>1,'name'=>'Suporte PrimeGest','email'=>'suporte@primegest.local','role'=>'SUPORTE','station_id'=>null,'active'=>1,'must_change'=>0,'password_hash'=>'HASHVAL'];
 if(str_starts_with($s,'SELECT * FROM pb_login_limits'))$this->data=[['started'=>time(),'attempts'=>0]];
 elseif(str_starts_with($s,'SELECT * FROM pb_users WHERE email='))$this->data=$p[0]===$u['email']?[$u]:[];
 elseif(str_starts_with($s,'SELECT id,name,email,role,station_id,must_change FROM pb_users WHERE id='))$this->data=[array_diff_key($u,['password_hash'=>1,'active'=>1])];
 elseif(str_starts_with($s,'SELECT p.*,COALESCE(m.entries')||str_starts_with($s,'SELECT m.*,p.name product')||str_starts_with($s,'SELECT station_id,method,COUNT(*) count')||str_starts_with($s,'SELECT s.id,s.station_id,s.created_at')||str_starts_with($s,'SELECT s.*,u.name operator FROM pb_shifts'))$this->data=[];
 elseif(preg_match('/^(INSERT|UPDATE|DELETE)/',$s))$this->data=[];
 else throw new RuntimeException('SQL not mocked: '.$s);return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->data;}
}
class DemoConnection extends PDO {private bool $tx=false;public function __construct(){}public function prepare(string $q,array $options=[]):PDOStatement|false{return new DemoStatement($q);}public function beginTransaction():bool{return $this->tx=true;}public function commit():bool{$this->tx=false;return true;}public function rollBack():bool{$this->tx=false;return true;}public function inTransaction():bool{return $this->tx;}}
$pdo=new DemoConnection;
'''.replace('HASHVAL',HASH)
checks=0
def ok(x,label):
 global checks
 assert x,label
 checks+=1;print('OK:',label,flush=True)
with tempfile.TemporaryDirectory() as td:
 root=pathlib.Path(td);p=root/'primebar';shutil.copytree(SRC,p)
 (p/'conexao.php').unlink()
 with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
 base=f'http://127.0.0.1:{port}/primebar/'
 proc=subprocess.Popen(['php','-d','opcache.enable_cli=0','-S',f'127.0.0.1:{port}','-t',td],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 try:
  time.sleep(.35)
  try:urllib.request.urlopen(base)
  except urllib.error.HTTPError as exc:ok(exc.code==503 and 'não está na pasta primebar' in exc.read().decode(),'diagnóstico de conexao.php ausente')
  (p/'conexao.php').write_text("<?php throw new PDOException('could not find driver');")
  try:urllib.request.urlopen(base)
  except urllib.error.HTTPError as exc:ok(exc.code==503 and 'pdo_mysql' in exc.read().decode(),'diagnóstico de extensão MySQL ausente')
  (p/'conexao.php').write_text(FIXTURE)
  session=requests.Session()
  response=session.get(base+'public/index.php');ok(response.url.endswith('/primebar/index.php'),'URL anterior redirecionada para a nova raiz')
  html=response.text;ok(response.status_code==200 and 'Bem-vindo ao Prime Bar' in html,'formulário de login PHP')
  csrf=re.search(r'name="csrf" value="([^"]+)"',html).group(1)
  response=session.post(base+'index.php',data={'csrf':csrf,'op':'login','email':'suporte@primegest.local','password':'incorreta'});ok('inválidos' in response.text,'rejeição de senha errada pelo PHP')
  response=session.post(base+'index.php',data={'csrf':csrf,'op':'login','email':'suporte@primegest.local','password':'PG!ciApPBPUUrUQXCzwMlvFxkNZ#9'});ok(response.status_code==200 and 'id="boot"' in response.text,'login PHP e sessão com PDO simulado e hash SQL')
  authenticated=response.text
  filters='&start=2026-12-01&end=2026-12-10&station=0&scope=all'
  result=session.get(base+'index.php?api=report'+filters);ok(result.status_code==200 and len(result.json()['document']['sections'])==5,'relatório HTTP autenticado')
  for fmt,magic,mime in [('xlsx',b'PK','spreadsheetml'),('pdf',b'%PDF','application/pdf')]:
   result=session.get(base+'index.php?api=report-download'+filters+'&format='+fmt);ok(result.status_code==200 and result.content.startswith(magic) and mime in result.headers['Content-Type'] and 'attachment' in result.headers['Content-Disposition'],'download HTTP '+fmt)
  result=session.get(base+'index.php?api=report-download'+filters+'&format=csv');ok(result.status_code==422,'formato inválido rejeitado')

  with sync_playwright() as pw:
   browser=pw.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox','--disable-dev-shm-usage']);page=browser.new_page(viewport={'width':1440,'height':900});page.set_default_timeout(5000);errors=[];page.on('pageerror',lambda error:errors.append(str(error)))
   state={'ok':True,'user':{'id':1,'name':'Suporte PrimeGest','email':'suporte@primegest.local','role':'SUPORTE','station_id':None,'must_change':0},'revision':1,'time':'21:00:00','products':[{'id':1,'name':'Cerveja teste','category':'Bebidas','barcode':'123','price_cents':1200,'cost_cents':500,'stock':20,'min_stock':3,'active':1}],'shifts':{'1':{'id':1,'station_id':1,'total':0,'expected':10000,'opening_cents':10000,'count':0},'2':{'id':2,'station_id':2,'total':0,'expected':0,'opening_cents':0,'count':0}},'sales':[],'users':[{'id':1,'name':'Suporte PrimeGest','email':'suporte@primegest.local','role':'SUPORTE','active':1,'has_cpf':0}],'pending':0,'features':{'tables_enabled':0,'menu_enabled':0},'tables':[],'tableOrders':[]}
   sale={'id':5,'token':'AABBCCDDEEFF1122','station':'Bar','station_id':1,'operator':'Suporte PrimeGest','status':'PAGA','method':'PIX','total_cents':1200,'received_cents':1200,'created_at':'2026-12-10 21:00:00','items':[{'id':1,'product_id':1,'product_name':'Cerveja teste','qty':1,'unit_cents':1200,'delivered':0}], 'table':None}
   mock="""window.__state=STATE; window.__sale=SALE; window.__requests=[];
window.fetch=async(url,opt)=>{let j={ok:true};if(url.includes('api=state'))j=window.__state;
else if(url.includes('api=report-download')){window.__reportDownload=url;return new Response('TESTE',{status:200,headers:{'Content-Type':url.includes('format=pdf')?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'}});}
else if(url.includes('api=report')){window.__reportQuery=url;j={ok:true,document:{title:'Relatório gerencial',issued:'10/12/2026 21:00:00',operator:'Suporte PrimeGest',period:'10/12/2026 a 10/12/2026',station:'Bar e Boate',limited:false,indicators:[['Vendas pagas',71.5,'money','Vendas pagas']],sections:[{title:'Posição de estoque',note:'Estoque atual',columns:[{label:'Produto',type:'text'},{label:'Saldo',type:'int'}],rows:[['Cerveja teste',19]]}]}};}
else if(url.includes('api=lookup')||url.includes('api=sale'))j.sale=window.__sale;
else if(url.includes('api=action')){const d=JSON.parse(opt.body);window.__requests.push(d);if(d.op==='sell'){window.__state.products[0].stock--;window.__state.revision++;window.__state.pending=1;j.sale=window.__sale;}else if(d.op==='cancel'){window.__sale.status='CANCELADA';window.__sale.cancel_reason=d.reason;window.__state.sales.forEach(x=>{if(x.id===d.id)x.status='CANCELADA';});window.__state.products[0].stock++;window.__state.revision++;j.sale=window.__sale;}else if(d.op==='deliver'){window.__sale.items[0].delivered=1;window.__state.pending=0;window.__state.revision++;j.sale=window.__sale;}else if(d.op==='identity'||d.op==='user'){}else if(d.op==='features'){window.__state.features={tables_enabled:+d.tables,menu_enabled:+d.menu};window.__state.revision++;window.__state.tables=[{id:1,name:'Mesa 01',station_id:1,active:1,token:'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'}];}else throw Error('Unexpected mock action '+d.op);}else throw Error('Unexpected mock endpoint '+url);return new Response(JSON.stringify(j),{status:200,headers:{'Content-Type':'application/json'}});};
""".replace('STATE',json.dumps(state)).replace('SALE',json.dumps(sale))
   # Network navigation in Chromium is blocked by this environment. Render the actual authenticated HTML locally, inline its own assets, and simulate API responses.
   offline=authenticated.replace('<head>','<head><base href="https://primebar.example/primebar/">')
   offline=re.sub(r'<link rel="stylesheet" href="assets/style.css[^"]*">',lambda m:'<style>'+(p/'assets/style.css').read_text()+'</style>',offline)
   offline=offline.replace('<script src="assets/qr.js" defer></script>','<script>'+mock+'</script><script>'+(p/'assets/qr.js').read_text()+'</script>')
   offline=offline.replace('<script src="assets/cpf.js?v=114" defer></script>','<script>'+(p/'assets/cpf.js').read_text()+'</script>')
   offline=offline.replace('<script src="assets/system.js?v=114" defer></script>','<script>'+(p/'assets/system.js').read_text()+'</script>')
   page.set_content(offline);page.get_by_role('heading',name='Visão geral').wait_for();page.wait_for_function("document.querySelector('#connection').textContent.startsWith('Online')");ok(True,'interface autenticada renderizada em Chromium com API simulada')
   page.locator('#profile-trigger').click();account=page.locator('#account-dialog');ok(account.is_visible() and 'Suporte PrimeGest' in account.inner_text() and 'suporte@primegest.local' in account.inner_text(),'modal de conta abre com nome e e-mail')
   ok(page.locator('#profile-trigger').get_attribute('aria-expanded')=='true' and page.locator('details.profile').count()==0,'dropdown substituído por modal nativa')
   ok(account.get_by_role('button',name='Usuários e permissões',exact=False).count()==1,'atalho de usuários para suporte')
   page.keyboard.press('Escape');ok(not account.is_visible(),'Escape fecha a conta');page.wait_for_function("document.querySelector('#profile-trigger').getAttribute('aria-expanded')==='false'")
   page.locator('#profile-trigger').click();account.get_by_role('button',name='Alterar minha senha',exact=False).click();ok(not account.is_visible() and page.locator('#dialog').get_by_role('heading',name='Alterar senha').is_visible(),'alteração de senha abre sem sobreposição');page.locator('#dialog').get_by_role('button',name='Voltar').click()
   page.locator('#profile-trigger').click();account.get_by_role('button',name='Meu CPF',exact=False).click();ok(page.locator('#dialog').get_by_role('heading',name='Cadastrar meu CPF').is_visible(),'atalho CPF funcional');cpf=page.locator('#dialog-form input[name=cpf]');cpf.press_sequentially('12345678900');ok(cpf.input_value()=='123.456.789-00','Meu CPF aplica máscara');page.locator('#dialog-form input[name=password]').fill('teste');page.locator('#dialog-form').get_by_role('button',name='Confirmar').click();page.wait_for_function("window.__requests.at(-1)?.op==='identity'");ok(page.evaluate("window.__requests.at(-1).cpf==='12345678900'"),'Meu CPF envia dígitos sem pontuação');page.wait_for_function("!document.querySelector('#dialog').open")
   page.locator('#profile-trigger').click();account.get_by_role('button',name='Usuários e permissões',exact=False).click();ok(not account.is_visible() and page.get_by_role('heading',name='Usuários e acesso').is_visible(),'atalho de usuários navega sem recarregar')
   ok(page.locator('#sidebar .side-footer').get_by_role('button',name='Encerrar sessão').is_visible() and page.locator('#nav').get_by_role('button',name='Encerrar sessão').count()==0,'saída separada no rodapé lateral')
   ok(page.locator('#sidebar .side-footer form input[name=csrf]').input_value()==page.locator('#account-dialog form input[name=csrf]').input_value(),'ambas as saídas usam POST com CSRF')
   page.locator('#nav').get_by_role('button',name='Visão geral').click()
   ok(page.locator('#nav').get_by_role('button',name='Mesas e pedidos').count()==0,'módulo desativado não aparece')
   page.locator('#nav').get_by_role('button',name='Caixa Bar').click();page.get_by_role('button',name='Cerveja teste',exact=False).click();ok('R$' in page.locator('#cart').inner_text(),'carrinho registra produto');
   page.locator('#search').fill('Cerveja');page.evaluate('window.__state.products[0].stock=19;window.__state.revision++');page.wait_for_timeout(2400);ok(page.locator('#search').input_value()=='Cerveja' and 'Cerveja teste' in page.locator('#cart').inner_text(),'polling preserva carrinho e pesquisa');ok('19 disponíveis' in page.locator('#products').inner_text(),'estoque atualizado sem recarregar')
   page.evaluate("""()=>{const s=window.__state;s.products.push(...Array.from({length:26},(_,i)=>({...s.products[0],id:i+2,name:'Bebida '+String(i+1).padStart(2,'0'),barcode:'B'+i})));s.sales=Array.from({length:52},(_,i)=>({id:i+100,station_id:i<26?1:2,total_cents:1200,method:i%2?'PIX':'DINHEIRO',status:'PAGA',created_at:'2026-12-10 21:00:00'}));s.revision++;}""");page.locator('#search').fill('');page.wait_for_function("document.querySelectorAll('#products .product').length===27")
   ok(page.evaluate("()=>{const a=document.querySelector('.pos-products-panel'),b=document.querySelector('#cart-panel'),p=document.querySelector('#products');return Math.abs(a.getBoundingClientRect().height-b.getBoundingClientRect().height)<1 && a.getBoundingClientRect().height===600 && getComputedStyle(p).gridTemplateColumns.split(' ').length===2 && p.scrollHeight>p.clientHeight}"),'caixa Bar: duas colunas, cards iguais e rolagem interna')
   page.locator('#products').evaluate('el=>el.scrollTop=150');page.evaluate('window.__state.revision++');page.wait_for_timeout(2300);ok(page.locator('#products').evaluate('el=>el.scrollTop')>=140,'rolagem de produtos preservada durante polling')
   t=page.locator('#pos-sales .data-table');ok(t.locator('tbody tr:not([hidden])').count()==10,'vendas paginadas em 10 registros');t.locator('[data-table-step="1"]').click();ok(t.locator('[data-table-page]').inner_text()=='2 / 3' and '#110' in t.locator('tbody tr:not([hidden])').first.inner_text(),'segunda página funcional')
   page.evaluate('window.__state.revision++');page.wait_for_timeout(2300);ok(t.locator('[data-table-page]').inner_text()=='2 / 3','página preservada no polling');q=t.locator('[data-table-search]');q.fill('pix');page.evaluate('window.__state.revision++');page.wait_for_timeout(2300);ok(q.input_value()=='pix' and q.evaluate('el=>document.activeElement===el') and t.locator('[data-table-page]').inner_text()=='1 / 2','busca e foco preservados no polling');t.locator('[data-table-size]').select_option('20');ok(t.locator('tbody tr:not([hidden])').count()==13,'seletor de registros funcional');q.fill('nao-existe');ok(t.locator('[data-table-empty]').is_visible(),'busca sem resultados informa estado vazio');q.fill('')
   page.locator('#nav').get_by_role('button',name='Caixa Boate').click();ok(page.evaluate("()=>Math.abs(document.querySelector('.pos-products-panel').getBoundingClientRect().height-document.querySelector('#cart-panel').getBoundingClientRect().height)<1") and page.locator('#pos-sales tbody tr:not([hidden])').count()==10,'Boate usa mesmo layout e paginação independente');page.locator('#nav').get_by_role('button',name='Caixa Bar').click();ok('Cerveja teste' in page.locator('#cart').inner_text(),'carrinho Bar preservado ao alternar caixas')
   page.set_viewport_size({'width':390,'height':844});ok(page.evaluate("()=>document.documentElement.scrollWidth<=innerWidth && getComputedStyle(document.querySelector('#products')).gridTemplateColumns.split(' ').length===2"),'PDV mobile sem rolagem horizontal da página');page.set_viewport_size({'width':1440,'height':900})
   page.evaluate('()=>{window.__printed=0;window.print=()=>{window.__printed++;};}');page.on('dialog',lambda d:d.accept());page.get_by_role('button',name='Confirmar venda e imprimir').click();page.get_by_role('heading',name='Venda #5').wait_for();ok(page.evaluate("window.__requests.at(-1).op==='sell' && window.__requests.at(-1).items[0].price===1200"),'venda envia payload correto');page.wait_for_function('window.__printed===1');ok(page.evaluate('window.__printed')==1,'impressão acionada após venda simulada');ok('AABBCCDDEEFF1122' in page.locator('#print').text_content(),'comprovante contém token')
   page.locator('#dialog').get_by_role('button',name='Fechar',exact=True).first.click();page.locator('#nav').get_by_role('button',name='Retirada de bebidas').click();page.locator('#lookup-token').fill(sale['token']);page.get_by_role('button',name='Consultar comprovante').click();page.get_by_role('button',name='Registrar retirada').click();page.locator('#dialog-form').get_by_role('button',name='Confirmar').click();page.wait_for_function("document.querySelector('#lookup-result').textContent.includes('Totalmente retirada')");ok(page.evaluate("window.__requests.at(-1).op==='deliver'"),'registro de retirada com resposta simulada')
   page.locator('#nav').get_by_role('button',name='Configurações').click();page.get_by_role('button',name='Configurar recursos').click();page.locator('select[name=tables]').select_option('1');page.locator('select[name=menu]').select_option('1');page.locator('#dialog-form').get_by_role('button',name='Confirmar').click();page.locator('#nav').get_by_role('button',name='Mesas e pedidos').wait_for();ok(True,'ativação dos módulos pela interface')
   page.locator('#nav').get_by_role('button',name='Mesas e pedidos').click();page.get_by_role('button',name='Mesa 01',exact=False).click();page.get_by_role('button',name='Link e QR Code').click();ok(page.locator('#dialog svg[aria-label="QR Code"]').count()==1,'QR Code gerado localmente');page.locator('#dialog').get_by_role('button',name='Fechar',exact=True).first.click();
   page.locator('#nav').get_by_role('button',name='Relatórios').click();page.get_by_role('heading',name='Relatório gerencial').wait_for();ok(page.get_by_role('heading',name='Consultar detalhes').is_visible(),'visão geral simplificada');ok(page.locator('#report-result .report-section').count()==0,'sem tabelas acumuladas na visão geral');page.locator('#report-tabs').get_by_role('button',name='Estoque').click();page.wait_for_function("window.__reportQuery.includes('scope=stock')");page.get_by_role('button',name='Exportar Excel').click();page.wait_for_function("window.__reportDownload.includes('format=xlsx')");ok('scope=stock' in page.evaluate('window.__reportDownload'),'exportação usa filtros aplicados');page.get_by_role('button',name='Baixar PDF').click();page.wait_for_function("window.__reportDownload.includes('format=pdf')");ok(True,'download PDF pela interface');ok(page.get_by_role('button',name='Imprimir',exact=True).count()==0,'sem botão de impressão de relatórios');ok('Cerveja teste' in page.locator('#report-result').inner_text(),'tabela da categoria renderizada');
   page.set_viewport_size({'width':390,'height':844});ok(page.evaluate('document.documentElement.scrollWidth<=innerWidth'),'relatório sem rolagem horizontal da página em mobile');page.locator('#profile-trigger').click();ok(account.is_visible() and page.evaluate('document.querySelector("#account-dialog").getBoundingClientRect().width<=innerWidth'),'modal responsiva em celular');account.get_by_role('button',name='Fechar minha conta').click();page.locator('#open-nav').click();ok(page.locator('#sidebar .side-footer').get_by_role('button',name='Encerrar sessão').is_visible(),'saída no menu mobile');page.locator('#nav').get_by_role('button',name='Produtos e estoque').click();ok(page.get_by_role('heading',name='Produtos e estoque').is_visible(),'navegação mobile');page.wait_for_timeout(300);ok(page.evaluate('document.documentElement.scrollWidth<=innerWidth'),'sem rolagem horizontal da página em 390 px');ok(not errors,'sem erros JS no fluxo exercitado: '+str(errors))
   # Render the actual interface with a cashier boot record for both stations.
   for st,label in [(1,'Bar'),(2,'Boate')]:
    operator={**state['user'],'id':st+10,'name':'Caixa '+label,'role':'CAIXA','station_id':st}
    cashier_state={**state,'user':operator,'sales':[{**sale,'station_id':st,'station':label}]}
    cashier_sale={**sale,'station_id':st,'station':label,'shift_closed_at':None}
    cashier_html=re.sub(r'(<script id="boot" type="application/json">)(.*?)(</script>)',lambda m:m[1]+json.dumps({'user':operator,'csrf':csrf})+m[3],offline)
    cashier_html=cashier_html.replace(json.dumps(state),json.dumps(cashier_state)).replace(json.dumps(sale),json.dumps(cashier_sale))
    cp=browser.new_page(viewport={'width':1200,'height':850});cp.set_default_timeout(5000);cp.set_content(cashier_html);cp.locator('#pos-sales tbody tr[data-do=sale]').first.wait_for();cp.locator('#pos-sales tbody tr[data-do=sale]').first.click()
    ok(cp.get_by_role('button',name='Cancelar venda').is_enabled(),label+' pode cancelar venda própria');ok(cp.evaluate("()=>{const a=document.querySelector('#dialog .receipt').getBoundingClientRect(),b=document.querySelector('#dialog-content').getBoundingClientRect();return Math.abs(a.x+a.width/2-b.x-b.width/2)<1}"),label+' comprovante centralizado')
    cp.evaluate('window.print=()=>{}');cp.get_by_role('button',name='Imprimir comprovante').click();cp.emulate_media(media='print');ok(cp.evaluate("getComputedStyle(document.querySelector('#print .receipt')).marginLeft==='0px'"),label+' impressão alinhada à esquerda');cp.emulate_media(media='screen')
    cp.get_by_role('button',name='Cancelar venda').click();cp.locator('#dialog-form input[name=reason]').fill('Pedido desistido');cp.locator('#dialog-form input[name=refund]').check();cp.locator('#dialog-form').get_by_role('button',name='Confirmar').click();cp.locator('#dialog .receipt h3').get_by_text('VENDA CANCELADA').wait_for();ok(cp.evaluate("window.__requests.at(-1).op==='cancel' && window.__requests.at(-1).reason==='Pedido desistido'"),label+' envio de cancelamento e recibo atualizado');ok(cp.get_by_role('button',name='Cancelar venda').count()==0,label+' não oferece segundo cancelamento');cp.close()
   browser.close()
  logout_csrf=re.search(r'name="csrf" value="([^"]+)"',authenticated).group(1)
  response=session.post(base+'index.php',data={'csrf':logout_csrf,'op':'logout'});ok(response.status_code==200 and 'Bem-vindo ao Prime Bar' in response.text and 'id="boot"' not in response.text,'logout HTTP encerra a sessão')
  ok(session.get(base+'index.php?api=state').status_code==401,'API protegida após logout')
  ok(session.get(base+'index.php?api=report-download'+filters+'&format=xlsx').status_code==401,'download protegido após logout')
 finally:proc.terminate();proc.wait()
print(f'{checks} verificações HTTP/Chromium (PDO e operações comerciais simulados).')
