import tempfile, pathlib, shutil, subprocess, urllib.request, urllib.parse, urllib.error, http.cookiejar, re, time, os
src=pathlib.Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory() as td:
 p=pathlib.Path(td)/'primebar'; shutil.copytree(src,p)
 fixture='''<?php
class FakeStatement extends PDOStatement {
 private array $data=[]; public function __construct(private string $sql){}
 public function execute(?array $params=null):bool {
 $s=$this->sql;$params??=[];$hash='$HASH';$u=['id'=>1,'name'=>'Suporte PrimeGest','email'=>'suporte@primegest.local','role'=>'SUPORTE','station_id'=>null,'active'=>1,'must_change'=>1,'password_hash'=>$hash];
 if($s==='SHOW TABLES'){$this->data=array_map(fn($x)=>[$x],['pb_guard','pb_stations','pb_users','pb_login_limits','pb_products','pb_shifts','pb_sales','pb_sale_items','pb_stock_moves','pb_deliveries','pb_cash_moves','pb_audit','pb_features','pb_tables','pb_table_orders','pb_table_order_items','pb_user_identity']);}
 elseif(str_starts_with($s,'SELECT id FROM pb_guard')||str_starts_with($s,'SELECT id FROM pb_users WHERE active'))$this->data=[[1]];
 elseif(str_starts_with($s,'SELECT * FROM pb_login_limits'))$this->data=[['started'=>time(),'attempts'=>0]];
 elseif(str_starts_with($s,'SELECT * FROM pb_users WHERE email='))$this->data=$params[0]===$u['email']?[$u]:[];
 elseif(str_starts_with($s,'SELECT id,name,email,role,station_id,must_change FROM pb_users WHERE id=')){$this->data=[array_diff_key($u,['password_hash'=>1,'active'=>1])];}
 elseif(preg_match('/^(INSERT|UPDATE|DELETE)/',$s))$this->data=[];
 else throw new RuntimeException('SQL não simulado');return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $mode===PDO::FETCH_COLUMN?array_map(fn($x)=>array_values($x)[0],$this->data):$this->data;}
 public function fetchColumn(int $column=0):mixed{return isset($this->data[0])?array_values($this->data[0])[$column]:false;}
}
class FakeConnection extends PDO {private bool $tx=false;public function __construct(){}public function exec(string $s):int|false{return 0;}public function prepare(string $q,array $options=[]):PDOStatement|false{return new FakeStatement($q);} public function query(string $q,?int $fetchMode=null,mixed ...$args):PDOStatement|false{$s=$this->prepare($q);$s->execute();return $s;}public function beginTransaction():bool{return $this->tx=true;}public function commit():bool{$this->tx=false;return true;}public function rollBack():bool{$this->tx=false;return true;}public function inTransaction():bool{return $this->tx;}}
return new FakeConnection;
'''
 hash=re.search(r"'(\$argon2id[^']+)'",(p/'database/primebar.sql').read_text()).group(1)
 # Never connect to the configured database. Simulate a missing driver, then use a test double.
 (p/'conexao.php').write_text("<?php throw new PrimeDbError('DB-01');")
 proc=subprocess.Popen(['php','-d','opcache.enable_cli=0','-S','127.0.0.1:18853','-t',td],stdout=subprocess.DEVNULL,stderr=None)
 try:
  time.sleep(.4); base='http://127.0.0.1:18853/primebar/public/index.php';op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  try:op.open(base)
  except urllib.error.HTTPError as e: assert e.code==503 and 'DB-01' in e.read().decode(); print('OK HTTP: driver ausente, diagnóstico e status 503')
  else:raise AssertionError('expected 503')
  proc.terminate();proc.wait();(p/'conexao.php').write_text(fixture.replace('$HASH',hash));proc=subprocess.Popen(['php','-d','opcache.enable_cli=0','-S','127.0.0.1:18853','-t',td],cwd=p,stdout=subprocess.DEVNULL,stderr=None);time.sleep(.4)
  root=op.open('http://127.0.0.1:18853/primebar/'); assert root.geturl().endswith('/primebar/public/index.php'); print('OK HTTP: redirecionamento da raiz primebar')
  def get():return op.open(base).read().decode()
  html=get(); assert 'Bem-vindo' in html and 'flash error' not in html; print('OK HTTP: formulário de login com conexão simulada')
  def post(password):
   csrf=re.search(r'name="csrf" value="([^"]+)"',get()).group(1)
   return op.open(base,urllib.parse.urlencode(dict(op='login',csrf=csrf,email='suporte@primegest.local',password=password)).encode()).read().decode()
  assert 'Credenciais inválidas' in post('errada'); print('OK HTTP: rejeição de senha inválida')
  html=post('PG!ciApPBPUUrUQXCzwMlvFxkNZ#9');assert 'id="boot"' in html and '"must_change":1' in html; print('OK HTTP: login inicial, redirecionamento, sessão e área autenticada (PDO simulado)')
  # Force-password-change API guard.
  try:op.open(base+'?api=state')
  except urllib.error.HTTPError as e:assert e.code==422 and 'Altere a senha inicial' in e.read().decode();print('OK HTTP: API bloqueada até troca da senha')
  else:raise AssertionError('expected 422')
 finally:proc.terminate();proc.wait()
