<?php
// Testes isolados; nenhum acesso a banco real.
require __DIR__.'/../app/database.php';
$n=0;function expect(bool $v,string $label):void{global $n;if(!$v)throw new RuntimeException($label);$n++;}
function code(callable $f,string $c):void{try{$f();}catch(Throwable $e){expect(str_contains(db_diagnostic($e,'conexão','teste'),$c),'diagnóstico '.$c);return;}throw new RuntimeException('Falha esperada '.$c);}
$dir=sys_get_temp_dir().'/pgdb-'.bin2hex(random_bytes(8));mkdir($dir,0700);
try{
 code(fn()=>prime_database($dir.'/inexistente.php'),'DB-07');
 file_put_contents($dir.'/invalid.php','<?php $pdo=null;');code(fn()=>prime_database($dir.'/invalid.php'),'DB-08');
 file_put_contents($dir.'/bad.php','<?php throw new RuntimeException("segredo de teste");');code(fn()=>prime_database($dir.'/bad.php'),'DB-09');
 file_put_contents($dir.'/syntax.php','<?php $pdo = ;');code(fn()=>prime_database($dir.'/syntax.php'),'DB-09');
 foreach([1045=>'DB-02',1049=>'DB-03',2002=>'DB-04',1146=>'DB-05',1054=>'DB-05'] as $driver=>$c){$e=new PDOException('SQLSTATE[HY000] ['.$driver.'] segredo de teste');expect(str_contains(db_diagnostic($e,'conexão'),$c),$c);expect(!str_contains(db_diagnostic($e,'conexão'),'segredo'),'sem vazamento');}
 if(!in_array('mysql',PDO::getAvailableDrivers(),true))code(fn()=>conectar_banco('localhost',3306,'test','test','test'),'DB-01');
 class TestConnection extends PDO {public function __construct(){}}
 file_put_contents($dir.'/good.php','<?php return new TestConnection;');expect(prime_database($dir.'/good.php') instanceof PDO,'retorno PDO');
 file_put_contents($dir.'/old.php','<?php $pdo=new TestConnection;');expect(prime_database($dir.'/old.php') instanceof PDO,'configuração antiga');
 $sql=file_get_contents(__DIR__.'/../database/primebar.sql');preg_match('/\x27(\$argon2id[^\x27]+)\x27/',$sql,$m);expect(isset($m[1])&&password_verify('PG!ciApPBPUUrUQXCzwMlvFxkNZ#9',$m[1]),'senha inicial confere com SQL');
 echo "$n testes de conexão e instalação aprovados.\n";
}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
