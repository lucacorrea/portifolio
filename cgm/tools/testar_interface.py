from pathlib import Path
import subprocess, time, json, requests, re, os
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1];config=root/'config/conexao.php';old=config.read_text();config.write_text(old.replace("'APP_FORCE_HTTPS' => '1'","'APP_FORCE_HTTPS' => '0'"))
proc=subprocess.Popen(['php','-S','127.0.0.1:8866','-t',str(root/'public')],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
 time.sleep(.5);url='http://127.0.0.1:8866/'
 r=requests.get(url+'acesso.php');assert r.status_code==200 and 'CGM_BOOT' in r.text
 assert requests.get(url+'index.php',allow_redirects=False).status_code==303
 assert requests.get(url+'api.php?op=snapshot').status_code==401
 assert requests.get(url+'download.php?id=1').status_code==401
 assert requests.post(url+'actions-logout.php',data={'_csrf':'invalid'}).status_code==419
 assert requests.post(url+'actions-login.php',data={'_csrf':'invalid'},allow_redirects=False).status_code==303
 print('HTTP real: login, redirecionamento, API/anexo bloqueados e CSRF (sem conexão MySQL).')
 schema=json.loads((root/'config/modules.json').read_text()); pages=schema['PAGES']; nav=schema['NAV']; errors=[]; count=0
 with sync_playwright() as pw:
  browser=pw.chromium.launch(executable_path='/usr/bin/chromium',headless=True,args=['--no-sandbox'])
  p=browser.new_page(viewport={'width':1440,'height':900});p.on('pageerror',lambda e:errors.append(str(e)));p.set_content('<div id="app"></div><div id="overlay"></div><div id="toast"></div>');p.add_style_tag(path=str(root/'public/assets/style.css'));p.add_script_tag(content='window.CGM_BOOT='+json.dumps({'mode':'login','csrf':'test'}));p.add_script_tag(path=str(root/'public/assets/data.js'));p.add_script_tag(path=str(root/'public/assets/app.js'));p.wait_for_selector('#loginform');assert p.locator('#loginform').get_attribute('action')=='actions-login.php';assert p.locator('[data-role]').count()==0
  for role in nav:
   state={'db':{k:[] for k in pages},'prefs':{},'orgs':['Controladoria Geral','Secretaria de Saúde'],'context':{'role':role,'org':'Secretaria de Saúde','readonly':False,'actor_role':role},'user':{'id':1,'name':'Usuário de teste','role':role},'disabled':[],'env':'teste'}
   state['permissions']=json.loads(subprocess.check_output(['php','-r', 'require '+repr(str(root/'app/modules.php'))+'; echo json_encode(form_permissions(["role"=>'+repr(role)+',"readonly"=>false],[]));'],text=True))
   boot={'mode':'app','state':state,'csrf':'test'}
   p.close();p=browser.new_page(viewport={'width':1440,'height':900});p.on('pageerror',lambda e:errors.append(str(e)))
   p.set_content('<div id="app"></div><div id="overlay"></div><div id="toast"></div>');p.add_style_tag(path=str(root/'public/assets/style.css'));p.add_script_tag(content='window.CGM_BOOT='+json.dumps(boot,ensure_ascii=False));p.add_script_tag(path=str(root/'public/assets/data.js'));p.add_script_tag(path=str(root/'public/assets/app.js'));p.wait_for_selector('.layout')
   for g,ids in nav[role]:
    for id in ids:
     p.locator(f'.navscroll [data-nav="{id}"]').click();p.wait_for_selector('#content h1');count+=1
   p.locator('.sidebar-foot [data-nav="ajuda"]').click();count+=1
   p.locator('.profile').click();assert p.locator('.modal [data-act="logout"]').count()==1
   p.locator('.modal [data-act="close"]').click()
   if role=='suporte':
    p.locator('.navscroll [data-nav="usuarios"]').click();p.locator('[data-act="create"]').click();assert p.locator('#initialPassword').count()==1
   if role in ('cgm','secretaria'):
    p.locator('.navscroll [data-nav="processos"]').click();p.locator('[data-act="create"]').click();assert p.locator('#recordForm').count()==1
   pass
  browser.close()
 print('Interface com estado de teste injetado: '+str(count)+' acessos de navegação, quatro perfis, modais e formulários.')
 assert not errors,errors
 print('Nenhum erro JavaScript detectado.')
finally:
 proc.terminate();proc.wait();config.write_text(old)
