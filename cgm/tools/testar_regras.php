<?php
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../app/modules.php';require_once __DIR__.'/../app/auth.php';
function check(bool $v,string $msg): void {if(!$v)throw new RuntimeException($msg);echo "OK: $msg\n";}
check(count(schema()['PAGES'])===33,'33 módulos de registros');
check(count(schema()['ROLES'])===4,'4 perfis de acesso');
check(allowed(['role'=>'cgm'],'processos'),'CGM pode consultar processos');
check(!allowed(['role'=>'secretaria'],'usuarios'),'Secretaria não acessa usuários');
check(!allowed(['role'=>'gestao'],'logs'),'Gestão não acessa logs técnicos');
check(!row_visible(['role'=>'secretaria','org'=>'A'],['org'=>'B']),'Isolamento entre unidades');
check(row_visible(['role'=>'secretaria','org'=>'A'],['org'=>'A']),'Consulta de própria unidade');
check(!row_visible(['role'=>'secretaria','org'=>'A'],[]),'Registro sem unidade não é exposto à secretaria');
check(password_secure('Cgm#Senha123'),'Política de senha');check(!password_secure('123456'),'Senha fraca rejeitada');
$hash=password_hash('Cgm#Senha123',PASSWORD_ARGON2ID);check(password_verify('Cgm#Senha123',$hash),'Argon2id funciona no PHP local');
try{textval([], 'teste');throw new RuntimeException('Falhou');}catch(HttpError $e){echo "OK: campo não escalar rejeitado\n";}
