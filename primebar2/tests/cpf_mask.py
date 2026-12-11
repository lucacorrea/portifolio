"""Testes da máscara em Chromium, incluindo digitação, colagem e FormData."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import os
ROOT=Path(__file__).resolve().parent.parent
js=(ROOT/'assets/cpf.js').read_text()
checks=0
def ok(value, label):
    global checks
    assert value,label
    checks+=1
    print('OK:',label,flush=True)
with sync_playwright() as p:
    b=p.chromium.launch(executable_path=os.getenv('CHROMIUM','/usr/bin/chromium'),headless=True,args=['--no-sandbox','--disable-dev-shm-usage'])
    page=b.new_page()
    page.set_content('<form id="login"><input name="email" data-cpf-mask="login"></form><div id="dynamic"></div><script>'+js+'</script>')
    login=page.locator('[name=email]')
    for d,v in zip('12345678900',['1','12','123','123.4','123.45','123.456','123.456.7','123.456.78','123.456.789','123.456.789-0','123.456.789-00']):
        login.press_sequentially(d);ok(login.input_value()==v,'login progressivo '+v)
    ok(page.evaluate("new FormData(document.querySelector('#login')).get('email')")=='12345678900','login CPF sem pontuação no payload')
    login.fill('');login.press_sequentially('suporte@primegest.local');ok(login.input_value()=='suporte@primegest.local','e-mail normal')
    login.fill('');login.press_sequentially('12345678900@example.com');ok(login.input_value()=='12345678900@example.com','e-mail com prefixo numérico')
    login.fill('');login.press_sequentially('123.456@example.com');ok(login.input_value()=='123.456@example.com','e-mail com ponto digitado')
    login.fill('');login.press_sequentially('12.34@example.com');ok(login.input_value()=='12.34@example.com','e-mail numérico com ponto em outra posição')
    login.fill('12345678901234@example.com');ok(page.evaluate("new FormData(document.querySelector('#login')).get('email')")=='12345678901234@example.com','e-mail colado preservado')
    page.evaluate("document.querySelector('#dynamic').innerHTML='<form id=cpf-form><input name=cpf data-cpf-mask=cpf maxlength=14 inputmode=numeric></form>'")
    cpf=page.locator('[name=cpf]');cpf.press_sequentially('52998224725');ok(cpf.input_value()=='529.982.247-25','CPF em formulário dinâmico')
    ok(page.evaluate("new FormData(document.querySelector('#cpf-form')).get('cpf')")=='52998224725','cadastro envia somente dígitos')
    cpf.fill('12345678900');ok(cpf.input_value()=='123.456.789-00','colagem sem pontuação')
    cpf.fill('123.456.789-00');ok(cpf.input_value()=='123.456.789-00','colagem formatada')
    cpf.fill('abc12345678900');ok(cpf.input_value()=='123.456.789-00','letras removidas do CPF')
    cpf.fill('12345678900000');ok(cpf.input_value()=='123.456.789-00','limite de onze dígitos')
    cpf.evaluate('(el)=>el.setSelectionRange(4,4)');cpf.press('Backspace');ok(cpf.input_value()=='124.567.890-0','Backspace junto ao ponto')
    cpf.fill('');ok(page.evaluate("new FormData(document.querySelector('#cpf-form')).get('cpf')")=='' ,'CPF opcional em branco')
    b.close()
print(f'{checks} verificações de máscara aprovadas.')
