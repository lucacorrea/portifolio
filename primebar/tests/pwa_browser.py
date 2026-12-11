"""Interface de instalação em Chromium, com evento nativo simulado."""
from playwright.sync_api import sync_playwright
from pathlib import Path
import re, os
root=Path(__file__).resolve().parent.parent
html=(root/'index.php').read_text(); section=re.search(r'<div class="pwa-install".*?</div></div>',html).group(0)
js=(root/'assets/pwa.js').read_text()
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox'])
    page=browser.new_page(viewport={'width':390,'height':844})
    page.set_content(section+'<script>'+js+'</script>')
    button=page.get_by_role('button',name='Instalar aplicativo')
    assert button.is_visible()
    button.click(); assert page.locator('[data-pwa-help]').is_visible() and 'HTTPS' in page.locator('[data-pwa-help]').inner_text()
    page.evaluate("""()=>{window.__prompt=0;const ev=new Event('beforeinstallprompt',{cancelable:true});ev.prompt=async()=>{window.__prompt++};ev.userChoice=Promise.resolve({outcome:'accepted'});window.dispatchEvent(ev);}""")
    button.click();page.wait_for_function('window.__prompt===1');assert 'Instalação solicitada' in page.locator('[data-pwa-help]').inner_text()
    page.evaluate("window.dispatchEvent(new Event('appinstalled'))");assert not button.is_visible()
    browser.close()
print('4 verificações da interface PWA aprovadas (evento de instalação simulado).')
