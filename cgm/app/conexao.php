<?php
declare(strict_types=1);
function cgm_config(string $name,string $fallback=''): string {
    static $config=null;
    if($config===null){ $config=[]; foreach([dirname(dirname(__DIR__,2)).'/cgm360-private/conexao.php',dirname(__DIR__).'/config/conexao.local.php'] as $file){if(is_file($file)){ $v=require $file; if(is_array($v))$config=$v; break;}} }
    return (string)($config[$name]??$fallback);
}
function cgm_db(): PDO {
    static $pdo=null; if($pdo instanceof PDO)return $pdo;
    if(!extension_loaded('pdo_mysql'))throw new RuntimeException('Driver pdo_mysql não instalado.');
    $name=cgm_config('DB_NAME');$user=cgm_config('DB_USER');$pass=cgm_config('DB_PASS');
    if($name===''||$user===''||$pass==='')throw new RuntimeException('Configuração do banco de dados incompleta.');
    $host=cgm_config('DB_HOST','localhost');$port=cgm_config('DB_PORT','3306');
    $pdo=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
    $pdo->exec("SET time_zone = '-04:00'");return $pdo;
}
