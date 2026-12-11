<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
require __DIR__.'/app/core.php';require __DIR__.'/app/replica.php';
function sync_reply(int $status,array $data):never{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
try{
    // Explicit opt-in; this endpoint never operates on the local authority.
    if(!hybrid_mirror()||($_SERVER['REQUEST_METHOD']??'')!=='POST'||empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off')sync_reply(404,['ok'=>false,'reference'=>'PB-SYNC-001']);
    $cfg=require __DIR__.'/storage/hybrid.php';$key=$cfg['key']??'';$supplied=$_SERVER['HTTP_X_PG_SYNC_KEY']??'';
    if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!is_string($supplied)||!hash_equals($key,$supplied))sync_reply(403,['ok'=>false,'reference'=>'PB-SYNC-001']);
    $max=16*1024*1024;$raw=file_get_contents('php://input',false,null,0,$max+1);
    if(!is_string($raw)||strlen($raw)>$max)sync_reply(413,['ok'=>false,'reference'=>'PB-SYNC-007']);
    $d=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($d)||($d['version']??0)!==1||!is_array($d['snapshot']??null)||!is_string($d['base']??null))throw new RuntimeException('PB-SYNC-006');
    require db_config_path();if(!$pdo instanceof PDO)throw new RuntimeException('PB-SYNC-006');
    sync_reply(200,['ok'=>true]+replica_apply($pdo,$d['snapshot'],$d['base']));
}catch(Throwable $e){$code=in_array($e->getMessage(),['PB-SYNC-002','PB-SYNC-006'],true)?$e->getMessage():'PB-SYNC-003';$ref=$code.'-'.strtoupper(bin2hex(random_bytes(4)));error_log('PrimeGest '.$ref.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine());sync_reply($code==='PB-SYNC-002'?409:503,['ok'=>false,'reference'=>$ref]);}
