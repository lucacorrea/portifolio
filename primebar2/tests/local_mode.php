<?php
require __DIR__.'/../app/core.php';
function ck($condition,$message){if(!$condition)throw new RuntimeException($message);echo "OK: $message\n";}
putenv('PRIMEGEST_LOCAL_CONFIG');
ck(!local_mode()&&basename(db_config_path())==='conexao.php','hospedagem mantém configuração original');
require_payment_confirmation(['method'=>'PIX']);
putenv('PRIMEGEST_LOCAL_CONFIG=C:/private/conexao.php');
ck(local_mode()&&db_config_path()==='C:/private/conexao.php','servidor local usa conexão privada');
require_payment_confirmation(['method'=>'DINHEIRO']);
foreach(['PIX','DEBITO','CREDITO'] as $method){
    try{require_payment_confirmation(['method'=>$method]);throw new RuntimeException('Aceitou pagamento não confirmado');}catch(Rule $e){ck($e->reference==='PB-PG-001',$method.' exige autorização externa');}
    require_payment_confirmation(['method'=>$method,'external_confirmed'=>true]);
}
putenv('PRIMEGEST_LOCAL_CONFIG');
ck(!local_mode(),'teste não modifica modo hospedado');
