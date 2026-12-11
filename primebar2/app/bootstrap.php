<?php
declare(strict_types=1);
ini_set('display_errors','0');
date_default_timezone_set('America/Manaus');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
session_name('PRIMEGEST_NEW');
$cookiePath=rtrim(dirname($_SERVER['SCRIPT_NAME']??'/index.php'),'/').'/';
session_set_cookie_params(['path'=>$cookiePath,'httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf'];
require_once __DIR__.'/core.php';
require_once __DIR__.'/read.php';
function h(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function json_response(array $data,int $status=200):never{
    if(($data['ok']??true)===false){$data['error']=reference_error((string)($data['error']??'Falha na operação.'));if(preg_match('/\(Ref\. ([^)]+)\)/',$data['error'],$m))$data['reference']=$m[1];}
    http_response_code($status);header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
}
function json_body():array{
    $raw=file_get_contents('php://input',false,null,0,131073);
    if($raw===false||strlen($raw)>131072)fail('Solicitação muito grande.');
    try{$d=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException){fail('Solicitação inválida.');}
    if(!is_array($d))fail('Solicitação inválida.');return $d;
}
function csrf_check(string $csrf,mixed $candidate):void{
    if(!is_string($candidate)||!hash_equals($csrf,$candidate))fail('Sessão expirada. Entre novamente.');
}
function reference_error(string $message,string $code='PB-HTTP',?Throwable $e=null):string{
    if(preg_match('/\(Ref\. [^)]+\)/',$message))return $message;
    $ref=$code.'-'.strtoupper(bin2hex(random_bytes(4)));
    error_log('PrimeGest '.$ref.($e?' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine():''));
    return $message.' (Ref. '.$ref.')';
}
function friendly_error(Throwable $e):string{
    if($e instanceof Rule)return reference_error($e->getMessage(),$e->reference,$e);
    $ref='PB-SRV-'.strtoupper(bin2hex(random_bytes(4)));
    $driver=$e instanceof PDOException?(int)($e->errorInfo[1]??0):0;
    $state=$e instanceof PDOException?(string)($e->errorInfo[0]??$e->getCode()):'';
    error_log('PrimeGest '.$ref.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine().' SQLSTATE='.$state.' driver='.$driver);
    $msg=match(true){
        $e->getMessage()==='CONFIG_MISSING'=>'O conexao.php não está na pasta primebar da hospedagem. Envie esse arquivo diretamente pelo gerenciador de arquivos.',
        $e->getMessage()==='CONFIG_INVALID'=>'O conexao.php não criou a conexão PDO. Substitua pelo arquivo da entrega.',
        $driver===1045||$driver===1044=>'MySQL recusou a conexão. Confira usuário, senha e permissões do banco.',
        $driver===1049=>'Banco de dados não encontrado. Confira o nome no conexao.php.',
        $driver===2002||$driver===2003=>'Não foi possível alcançar o MySQL. Confira host e porta na hospedagem.',
        $driver===1146||$driver===1054||in_array($state,['42S02','42S22'],true)=>'Uma tabela ou coluna necessária não existe no banco atual. Confira o SQL V1.1 existente; não apague dados.',
        $driver===1062=>'Já existe um registro com esses dados.',
        $e->getMessage()==='could not find driver'=>'Habilite a extensão pdo_mysql no PHP da hospedagem.',
        $e->getMessage()==='AUTH_ARGON2_UNAVAILABLE'=>'O PHP precisa de Argon2id ou sodium para verificar a senha existente.',
        default=>'Falha interna. Consulte o log PHP da hospedagem com a referência abaixo.'
    };return $msg.' (Ref. '.$ref.')';
}
