"""Actual Chromium IndexedDB transactions with a simulated HTTPS API; no live MySQL."""
from pathlib import Path
import json, os
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1]
base='https://primegest-test.example/primebar/'
committed={}; online=True; drop=True
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox'])
    ctx=browser.new_context(service_workers='block')
    def serve(route):
        global drop
        u=route.request.url
        if '?api=' in u:
            if not online: return route.abort()
            if u.endswith('offline-session'): result={'ok':True,'uid':'7','csrf':'test'}
            else:
                d=route.request.post_data_json
                if d['op']=='offline_prepare': result={'ok':True,'reservation':{'station':1,'shift':8,'uid':'7','operator':'Caixa','device':d['device'],'products':[{'id':1,'name':'Bebida','price':500,'stock':4}]}}
                else:
                    key=d['request']; committed.setdefault(key,{'id':9,'token':key.replace('-','')[:16].upper()})
                    if drop: drop=False; return route.abort()
                    result={'ok':True,'sale':committed[key]}
            return route.fulfill(json=result)
        if u.endswith('browser-offline.js'): return route.fulfill(body=(root/'assets/browser-offline.js').read_text(),content_type='application/javascript')
        return route.fulfill(body='<script src="assets/browser-offline.js"></script>',content_type='text/html')
    ctx.route(base+'**',serve)
    page=ctx.new_page();page.goto(base+'index.php')
    page.evaluate('async()=>{await PGBrowser.activate(7);await PGBrowser.prepare(7,1,8)}')
    online=False
    o=page.evaluate('async()=>PGBrowser.checkout(7,1,[{id:1,qty:2}],1500)')
    page.reload();assert page.evaluate('PGBrowser.pendingCount(7)')==1
    page.evaluate('(token)=>PGBrowser.deliver(7,token)',o['token'])
    assert page.evaluate('(token)=>PGBrowser.deliver(7,token).then(()=>false,()=>true)',o['token'])
    online=True
    assert page.evaluate('PGBrowser.sync(7).then(()=>false,()=>true)')
    assert page.evaluate('PGBrowser.pendingCount(7)')==1
    assert page.evaluate('PGBrowser.sync(7)')['count']==1
    assert len(committed)==1 and page.evaluate('PGBrowser.pendingCount(7)')==0
    browser.close()
    print('OK: IndexedDB real no Chromium, reabertura, retirada única e reenvio idempotente com API simulada.')
