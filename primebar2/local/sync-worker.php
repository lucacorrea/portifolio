<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/core.php';require __DIR__.'/../app/replica.php';
if(!local_mode())exit(2);
$dir=hybrid_local_dir();$config=$dir.'/hybrid.json';if(!is_file($config))exit(0);
function sync_write(string $path,string $data):void {
    $tmp=$path.'.tmp';if(file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!rename($tmp,$path))throw new RuntimeException('PB-SYNC-008');
}
function sync_status(string $mode,?string $ref=null,?int $synced=null):void {
    global $dir;$path=$dir.'/sync-status.json';$old=json_decode((string)@file_get_contents($path),true);$s=['mode'=>$mode,'checked'=>time(),'synced'=>$synced??($old['synced']??null)];if($ref)$s['reference']=$ref;sync_write($path,replica_encode($s));
}
function sync_config(string $config):array {
    $c=json_decode((string)file_get_contents($config),true,8,JSON_THROW_ON_ERROR);$url=$c['url']??'';$key=$c['key']??'';$parts=is_string($url)?parse_url($url):false;
    if(!$parts||($parts['scheme']??'')!=='https'||empty($parts['host'])||!str_ends_with($parts['path']??'','/sync.php')||isset($parts['user'],$parts['pass'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])||preg_match('/[\r\n]/',$url)||!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException('PB-SYNC-001');
    $ca=$c['cafile']??'';if(!is_string($ca)||!is_readable($ca))throw new RuntimeException('PB-SYNC-001');return $c;
}
function sync_send(array $c,string $payload):array {
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nX-PG-Sync-Key: ".$c['key']."\r\nConnection: close\r\n",'content'=>$payload,'timeout'=>25,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'cafile'=>$c['cafile']]]);
    $body=@file_get_contents($c['url'],false,$ctx,0,16384);if($body===false)throw new RuntimeException('PB-SYNC-OFF');
    $status=$http_response_header[0]??'';$j=json_decode($body,true);
    if(!preg_match('/^HTTP\/\S+ 200\b/',$status)||!is_array($j)||($j['ok']??false)!==true){$ref=$j['reference']??'';throw new RuntimeException(is_string($ref)&&preg_match('/^PB-SYNC-[A-Z0-9]+(?:-[A-F0-9]{8})?$/D',$ref)?$ref:'PB-SYNC-003');}return $j;
}
function sync_tick():void {
    global $dir,$config;
    $c=sync_config($config);$target=hash('sha256',$c['url'].'|'.$c['key']);$basePath=$dir.'/sync-base.json';$pendingPath=$dir.'/sync-pending.json';
    $base='';if(is_file($basePath)){$b=json_decode((string)file_get_contents($basePath),true,8,JSON_THROW_ON_ERROR);if(($b['target']??'')!==$target||!preg_match('/^[a-f0-9]{64}$/D',$b['digest']??''))throw new RuntimeException('PB-SYNC-002');$base=$b['digest'];}
    if(is_file($pendingPath)){
        $p=json_decode((string)file_get_contents($pendingPath),true,64,JSON_THROW_ON_ERROR);if(($p['target']??'')!==$target||!is_array($p['snapshot']??null)||!is_string($p['base']??null))throw new RuntimeException('PB-SYNC-008');
    }else{
        require db_config_path();if(!$pdo instanceof PDO)throw new RuntimeException('PB-SYNC-006');
        $p=['version'=>1,'target'=>$target,'base'=>$base,'snapshot'=>replica_snapshot($pdo)];$pdo=null;
        $encoded=replica_encode($p);if(strlen($encoded)>16*1024*1024)throw new RuntimeException('PB-SYNC-007');
        sync_write($pendingPath,$encoded);
    }
    replica_validate($p['snapshot']);$digest=replica_digest($p['snapshot']);unset($p['target']);
    $j=sync_send($c,replica_encode($p));if(!is_string($j['digest']??null)||!hash_equals($digest,$j['digest']))throw new RuntimeException('PB-SYNC-003');
    sync_write($basePath,replica_encode(['target'=>$target,'digest'=>$digest]));if(!unlink($pendingPath))throw new RuntimeException('PB-SYNC-008');
    sync_status('online',null,time());
}
$lock=fopen($dir.'/sync-worker.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit(3);
$once=in_array('--once',$argv,true);
do{
    try{sync_tick();$exit=0;}catch(Throwable $e){$code=$e->getMessage();if(!preg_match('/^PB-SYNC-(?:[0-9]{3}|OFF)(?:-[A-F0-9]{8})?$/D',$code))$code='PB-SYNC-003';$ref=preg_match('/-[A-F0-9]{8}$/D',$code)?$code:$code.'-'.strtoupper(bin2hex(random_bytes(4)));$mode=str_starts_with($code,'PB-SYNC-002')?'conflict':($code==='PB-SYNC-OFF'?'offline':'pending');try{sync_status($mode,$ref);}catch(Throwable $ignored){}error_log('PrimeGest '.$ref.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine());$exit=1;}
    if(!$once)sleep(15);
}while(!$once);
exit($exit);
