<?php
require __DIR__.'/../app/core.php';require __DIR__.'/../app/replica.php';
function ck($v,$s){if(!$v)throw new RuntimeException($s);echo "OK: $s\n";}
$a=array_fill_keys(array_keys(replica_schema()),[]);$a['pb_guard']=[['1','10']];$a['pb_stations']=[['1','Bar'],['2','Boate']];$a['pb_features']=[['1','0','0']];$a['pb_users']=[['1','A','a@b.c','hash','SUPORTE',null,'1','0']];replica_validate($a);
$b=$a;$b['pb_guard'][0][1]='11';$b['pb_features'][0][1]='1';$c=$b;$c['pb_guard'][0][1]='12';
ck(replica_decision($a,$a,'')==='same','pareamento somente com bases iguais');
ck(replica_decision($a,$b,'')==='conflict','primeiro pareamento nao sobrescreve dados');
ck(replica_decision($a,$b,replica_digest($a))==='apply','atualizacao com base confirmada');
ck(replica_decision($b,$b,replica_digest($a))==='same','reenvio apos resposta perdida sem duplicacao');
ck(replica_decision($c,$b,replica_digest($a))==='conflict','conflito de versoes');
ck(replica_decision($b,$a,replica_digest($b))==='conflict','revisao antiga rejeitada');
ck(replica_older('9999999999999999999','10000000000000000000'),'comparacao de bigint sem overflow');
try{$x=$b;$x['pb_users'][0][]='extra';replica_validate($x);throw new LogicException('aceitou schema invalido');}catch(RuntimeException $e){ck($e->getMessage()==='PB-SYNC-006','linha invalida bloqueada');}
ck(!hybrid_mirror(),'instalacao hospedada sem configuracao continua normal');
putenv('PRIMEGEST_LOCAL_CONFIG=/tmp/primegest/private/conexao.php');ck(!hybrid_mirror(),'local nunca e replica');putenv('PRIMEGEST_LOCAL_CONFIG');
