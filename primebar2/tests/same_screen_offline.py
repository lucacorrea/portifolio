"""Chromium DOM test with in-memory API/IndexedDB mocks (no external navigation)."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import os,re,json
root=Path(__file__).resolve().parents[1]
user={'id':7,'name':'Suporte','email':'test@example.com','role':'SUPORTE','station_id':None,'must_change':0}
state={'ok':True,'user':user,'revision':1,'time':'12:00','products':[{'id':1,'name':'Água','category':'Bebidas','barcode':'00123','price_cents':500,'cost_cents':200,'stock':12,'available_stock':8,'min_stock':2,'active':1}], 'shifts':{'1':{'id':8,'station_id':1,'opened_at':'2026-12-11 10:00','opening_cents':0,'expected':0,'total':0,'count':0}},'sales':[],'users':[],'pending':0,'features':{'tables_enabled':1,'menu_enabled':1},'tables':[],'tableOrders':[]}
html=(root/'offline-shell.html').read_text().replace('<body hidden>','<body>').replace('<script id="boot" type="application/json">{}</script>','<script id="boot" type="application/json">'+json.dumps({'user':user,'csrf':'test'})+'</script>')
html=re.sub(r'<script src="[^\"]+" defer></script>','',html)
mock='''window.confirm=()=>true;window.print=()=>{};window.__online=true;
const snap=STATE;
const local={owner:'7',device:'test',epoch:0,blocked:{},reservations:{1:{shift:8,at:Date.now(),products:[{id:1,name:'Água',price:500,stock:4}]}},orders:[]};
window.PGOffline={ref:(m)=>m,owner:()=>null,list:()=>[],update:()=>{},disable:()=>{}};
window.PGBrowser={ref:m=>m,valid:r=>!!r,activate:async()=>{},saveView:async()=>{},view:async()=>({uid:'7',at:Date.now(),data:JSON.parse(JSON.stringify(snap))}),read:async()=>JSON.parse(JSON.stringify(local)),pendingCount:async()=>local.orders.filter(o=>!o.synced).length,sync:async()=>{for(const o of local.orders)o.synced=true;return {count:1}},request:async()=>({uid:'7',csrf:'test'}),saveRead:async()=>{},readSaved:async()=>null,normalizeToken:s=>s,lock:async()=>{},checkout:async(uid,station,items,received)=>{const o={uid:String(uid),operator:'Suporte',station,shift:8,request:'abc',token:'1234567890ABCDEF',items,total:items.reduce((a,i)=>a+i.qty*i.price,0),received,created:Date.now(),synced:false,delivered:false,sealed:false};local.reservations[1].products[0].stock-=items[0].qty;local.orders.push(o);local.epoch++;return o;},deliver:async(uid,t)=>{const o=local.orders.find(o=>o.token===t);o.delivered=true;return o;}};
window.fetch=async(url,opt)=>{if(!window.__online)throw Error('offline');return new Response(JSON.stringify(snap),{status:200,headers:{'Content-Type':'application/json'}});};
'''.replace('STATE',json.dumps(state))
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox'])
    page=browser.new_page(viewport={'width':1400,'height':900});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
    page.set_content(html);page.add_script_tag(content=mock);page.add_script_tag(content=(root/'assets/system.js').read_text());page.wait_for_function('connected===true',timeout=5000)
    page.evaluate("switchPage('bar')");page.locator('#search').fill('00123');page.locator('#search').press('Enter');assert page.locator('#cart-count').inner_text()=='1 item'
    page.evaluate("window.__online=false;window.dispatchEvent(new Event('offline'))");page.wait_for_function("!connected && offlineReady(1) && drafts[1].method==='DINHEIRO'",timeout=5000);assert page.locator('#cart-count').inner_text()=='1 item';assert page.locator('#products').is_visible();assert page.locator('#connection').inner_text().startswith('Offline')
    page.locator('#received').fill('10,00');page.locator('#sell').click();page.locator('#receipt-print-next').wait_for(timeout=5000);assert '1234567890ABCDEF' in page.locator('#dialog').inner_text();page.locator('#receipt-print-next').click();assert '2ª via' in page.locator('#receipt-print-next').inner_text();page.evaluate('closeDialog()')
    page.evaluate("switchPage('bar-vendas')");assert 'Venda offline' in page.locator('#pos-sales').inner_text();page.evaluate("switchPage('delivery')");page.evaluate("selectReceipt('1234567890ABCDEF')");assert 'Venda offline' in page.locator('#lookup-result').inner_text();page.evaluate('quickDeliver()');assert 'Totalmente retirada' in page.locator('#lookup-result').inner_text()
    for section in ['home','stock','users','tables','settings','bar-turno','boate','report']:
        page.evaluate('(p)=>switchPage(p)',section);assert page.locator('#main').is_visible();assert page.locator('#main').inner_text().strip()
    page.wait_for_function("document.getElementById('report-live')?.textContent.includes('Offline')",timeout=5000)
    page.evaluate("window.__online=true;window.dispatchEvent(new Event('online'))");page.wait_for_function('connected===true',timeout=5000)
    assert page.evaluate('page')=='report';assert not errors,errors
    browser.close()
print('OK: mesmas telas, carrinho, leitura, duas vias, retirada local, navegação e reconexão (Chromium com API e armazenamento simulados).')
