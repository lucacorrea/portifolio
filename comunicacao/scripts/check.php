<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/bootstrap.php';require dirname(__DIR__).'/app/workflow.php';
echo 'PHP: '.PHP_VERSION."\n";echo 'Argon2id: '.(defined('PASSWORD_ARGON2ID')?'disponível':'bcrypt cost 12')."\n";echo 'PDO MySQL: '.(extension_loaded('pdo_mysql')?'OK':'AUSENTE')."\n";echo 'ffprobe: '.(function_exists('proc_open')&&is_executable($config['ffprobe'])?'OK':'AUSENTE ou bloqueado')."\n";echo 'upload_max_filesize: '.ini_get('upload_max_filesize')."\n";echo 'post_max_size: '.ini_get('post_max_size')."\n";
try{echo 'Storage: '.(is_writable(wfStorage())?'OK':'sem escrita')."\n";echo 'Banco: '.db()->query('SELECT VERSION()')->fetchColumn()."\n";}catch(Throwable $e){fwrite(STDERR,"Banco/storage indisponível. Confira configuração.\n");exit(1);}
