<?php
declare(strict_types=1);
require_once __DIR__.'/security.php';
$config=require dirname(__DIR__).'/config/app.php';
date_default_timezone_set('UTC');
function db(): PDO {
 global $config;
 static $pdo=null;
 if ($pdo instanceof PDO) return $pdo;
 if ($config['name']===''||$config['user']===''||!preg_match('/^\d{1,5}$/D',$config['port'])) throw new RuntimeException('DB-CONFIGURACAO');
 $pdo=new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname='.$config['name'].';charset=utf8mb4',
  $config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
 $pdo->exec("SET time_zone = '+00:00'");
 return $pdo;
}
function audit(PDO $db,string $action,?int $actor=null,?int $target=null): void {
 $q=$db->prepare('INSERT INTO eventos_auditoria(action,actor_id,target_user_id) VALUES(?,?,?)');$q->execute([$action,$actor,$target]);
}
function startWeb(): void {
 global $config;
 $https=isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!==''&&strtolower((string)$_SERVER['HTTPS'])!=='off';
 $local=$config['env']==='local'&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
 header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
 header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
 if(!$https&&!$local){http_response_code(400);exit('A versão funcional exige conexão HTTPS.');}
 ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
 session_name('SECOM_FUNCIONAL');
 $path=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/').'/';
 session_set_cookie_params(['lifetime'=>0,'path'=>$path,'secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
 session_start();csrfToken();
}
function currentUser(PDO $db): ?array {
 if(!isset($_SESSION['uid']))return null;
 if(expiredSession($_SESSION,time())){endIdentity();return null;}
 $q=$db->prepare('SELECT id,name,email,role_code,active,must_change_password,auth_version FROM usuarios WHERE id=?');
 $q->execute([$_SESSION['uid']]);$u=$q->fetch();
 if(!$u||!(int)$u['active']||!isset(ROLE_LABELS[$u['role_code']])||!hash_equals((string)$u['auth_version'],(string)($_SESSION['auth_version']??''))){endIdentity();return null;}
 $_SESSION['seen']=time();return $u;
}
