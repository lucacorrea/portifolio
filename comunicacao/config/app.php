<?php
declare(strict_types=1);
// Configuration is outside the HTTP root. Process environment overrides .env.
$local=is_file(__DIR__.'/local.php')?require __DIR__.'/local.php':[];
$envFile=dirname(__DIR__).'/.env';
$values=[];
if(is_file($envFile)){
 $values=parse_ini_file($envFile,false,INI_SCANNER_RAW);
 if($values===false)throw new RuntimeException('Arquivo .env inválido.');
}
$read=static function(string $key,string $default='')use($values,$local):string{
 $v=getenv($key);return $v!==false?$v:(string)($values[$key]??$local[$key]??$default);
};
return ['env'=>$read('APP_ENV','production'),'host'=>$read('DB_HOST','localhost'),'port'=>$read('DB_PORT','3306'),'name'=>$read('DB_NAME'),'user'=>$read('DB_USER'),'password'=>$read('DB_PASSWORD'),'timezone'=>$read('APP_TIMEZONE','America/Manaus'),'storage'=>$read('STORAGE_PATH',dirname(__DIR__).'/storage'),'ffprobe'=>$read('FFPROBE_PATH','/usr/bin/ffprobe'),'max_upload'=>(int)$read('MAX_UPLOAD_BYTES','104857600')];
