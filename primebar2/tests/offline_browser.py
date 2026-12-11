"""Teste real do service worker e queda de rede no Chromium, sem MySQL."""
from pathlib import Path
import os, socket, subprocess, tempfile, shutil, time
from playwright.sync_api import sync_playwright
src=Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory() as td:
    root=Path(td)/'primebar';shutil.copytree(src,root)
    # Shell de teste sem sessão, só habilita catálogo como se o snapshot tivesse chegado.
    (root/'test-shell.html').write_text('''<!doctype html><script src="assets/offline-store.js?v=130"></script><script>PGOffline.enable(7);PGOffline.update(7,{products:[{id:3,name:'Água',category:'Bebidas',barcode:'00123',price_cents:500,active:1,stock:8}],shifts:{1:{id:12}}});navigator.serviceWorker.register('./sw.js',{scope:'./'});</script>''')
    with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
    base=f'http://127.0.0.1:{port}/primebar/'
    proc=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',td],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        time.sleep(.3)
        with sync_playwright() as p:
            browser=p.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox'])
            ctx=browser.new_context();page=ctx.new_page();errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
            page.goto(base+'test-shell.html');page.evaluate('navigator.serviceWorker.ready');page.wait_for_function('navigator.serviceWorker.controller !== null')
            ctx.set_offline(True);page.goto(base+'index.php',wait_until='load');page.get_by_role('heading',name='Modo offline').wait_for();page.get_by_role('button',name='Água',exact=False).click();page.get_by_role('button',name='Guardar pedido local').click();assert 'Pedido guardado' in page.locator('#status').inner_text();assert '1× Água' in page.locator('#queue').inner_text();print('OK: navegação offline e pedido salvo em Chromium',flush=True)
            page.reload();assert '1× Água' in page.locator('#queue').inner_text();assert page.evaluate('PGOffline.list(7).length')==1;assert page.evaluate('PGOffline.list(8).length')==0;print('OK: reabertura sem rede e isolamento lógico dos pedidos',flush=True)
            ctx.set_offline(False);page.goto(base+'offline.html');assert page.evaluate('PGOffline.list(7).length')==1;assert not errors,errors;print('OK: retorno de conexão preserva fila para revisão',flush=True);browser.close()
    finally:proc.terminate();proc.wait(timeout=5)
