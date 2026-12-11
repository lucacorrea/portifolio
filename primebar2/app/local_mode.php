<?php
declare(strict_types=1);
// Configuração privada do processo local; nunca é servida pelo Caddy.
function local_mode():bool { return getenv('PRIMEGEST_LOCAL_CONFIG', true)!==false && getenv('PRIMEGEST_LOCAL_CONFIG', true)!==''; }
function db_config_path():string {
    return local_mode() ? (string)getenv('PRIMEGEST_LOCAL_CONFIG', true) : dirname(__DIR__).'/conexao.php';
}
function require_payment_confirmation(array $d):void {
    if(local_mode() && ($d['method']??'')!=='DINHEIRO' && ($d['external_confirmed']??false)!==true)
        fail('Confirme a autorização do PIX ou cartão na instituição/maquininha antes de registrar.','PB-PG-001');
}
