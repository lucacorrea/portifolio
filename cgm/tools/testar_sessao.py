"""Local HTTP checks, without a real DB; no test-only login path in production."""
from pathlib import Path
import json,re,subprocess,time,requests
root=Path(__file__).resolve().parents[1]
config=root/'config/conexao.local.php'
original=config.read_text()
config.write_text(original.replace("'APP_FORCE_HTTPS' => '1'","'APP_FORCE_HTTPS' => '0'"))
proc=subprocess.Popen(['php','-S','127.0.0.1:8867','-t',str(root)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
url='http://127.0.0.1:8867/'
created=[]
try:
 time.sleep(.5)
 s=requests.Session()
 a=s.get(url,allow_redirects=False);assert a.status_code==302 and a.headers['Location']=='public/index.php'
 a=s.get(url+'public/index.php',allow_redirects=False);assert a.status_code==303 and a.headers['Location']=='acesso.php'
 a=s.get(url+'public/acesso.php');assert a.status_code==200 and '"mode":"login"' in a.text
 assert s.cookies.get('cgm360_sid_v2')
 cookie=s.cookies.get('cgm360_sid_v2'); file=root/'storage/sessions'/('sess_'+cookie);created.append(file)
 assert file.is_file()
 csrf=re.search(r'"csrf":"([a-f0-9]{64})"',a.text).group(1)
 a=s.post(url+'public/actions-login.php',data={'_csrf':csrf,'login':'','password':''},allow_redirects=False);assert a.status_code==303 and a.headers['Location']=='acesso.php'
 a=s.get(url+'public/acesso.php');assert 'Credenciais inválidas' in a.text
 assert s.get(url+'public/api.php?op=snapshot').status_code==401
 # Simulate an already existing authenticated session on disk solely to test a DB failure.
 # This does not exercise successful authentication or authorization.
 now=int(time.time())
 file.write_text(f'user_id|i:999;auth_at|i:{now};last_activity|i:{now};csrf|s:64:"{csrf}";')
 a=s.get(url+'public/index.php?page=processos',allow_redirects=False);assert a.status_code==503 and '"mode":"error"' in a.text
 assert 'user_id|i:999;' in file.read_text()
 a=s.get(url+'public/acesso.php',allow_redirects=False);assert a.status_code==503
 assert 'user_id|i:999;' in file.read_text()
 a=s.post(url+'public/actions-logout.php',data={'_csrf':csrf},allow_redirects=False);assert a.status_code==303 and a.headers['Location']=='acesso.php';assert not file.exists()
 print('HTTP: redirecionamento da raiz, acesso sem sessão, rejeição de credenciais vazias, cookie persistido, falha de banco sem apagar sessão simulada, logout e API protegida — OK.')
finally:
 proc.terminate();proc.wait();config.write_text(original)
 for f in created:
  f.unlink(missing_ok=True)
