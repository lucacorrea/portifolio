<?php
// Verificações estáticas e de diagnóstico sem conectar ao banco real.
require __DIR__.'/../app/database.php';
$n=0;function expect(bool $v,string $label):void{global $n;if(!$v)throw new RuntimeException($label);$n++;}
$root=dirname(__DIR__);$config=file_get_contents($root.'/conexao.php');
expect(substr_count($config,'new PDO(')===1,'PDO centralizado');
expect(!preg_match('/\brequire(?:_once)?\b|\binclude(?:_once)?\b|conectar_banco\(/',$config),'configuração autônoma');
foreach(['public/index.php','public/menu.php','bin/diagnostico.php','bin/migrate-cpf-key.php','tests/integration.php'] as $f){$code=file_get_contents($root.'/'.$f);expect(str_contains($code,"require __DIR__.'/../conexao.php'"),$f);expect(!str_contains($code,'new PDO('),$f.' sem outra conexão');}
foreach(['public/index.php','public/menu.php'] as $f){$code=file_get_contents($root.'/'.$f);expect(!str_contains($code,'check_installation('),$f.' sem preflight');}
foreach([1045=>'DB-02',1049=>'DB-03',2002=>'DB-04',1146=>'DB-05',1054=>'DB-05'] as $driver=>$c){$e=new PDOException('SQLSTATE[HY000] ['.$driver.'] segredo de teste');expect(str_contains(db_diagnostic($e,'conexão'),$c),$c);expect(!str_contains(db_diagnostic($e,'conexão'),'segredo'),'sem vazamento');}
expect(str_contains(db_diagnostic(new PDOException('could not find driver'),'conexão'),'DB-01'),'driver ausente');
expect(str_contains(db_diagnostic(new Error('Failed opening required conexao.php'),'conexão'),'DB-07'),'arquivo ausente');
echo "$n testes de conexão direta e diagnóstico aprovados.\n";
