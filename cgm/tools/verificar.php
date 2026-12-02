<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../app/modules.php';
try{echo 'PHP '.PHP_VERSION."\n";echo 'Argon2id: '.(in_array('argon2id',password_algos())?'OK':'FALHA')."\n";echo 'PDO MySQL: '.(extension_loaded('pdo_mysql')?'OK':'FALHA')."\n";$pdo=db();foreach(['users','login_limits','sequences','records','audit_logs','attachments','user_preferences','settings','record_versions'] as $t){$pdo->query("SELECT 1 FROM `$t` LIMIT 1");echo "$t: OK\n";}echo 'Uploads: '.(is_writable(APP_ROOT.'/storage/uploads')?'OK':'SEM PERMISSÃO')."\n";echo 'Suportes ativos: '.$pdo->query("SELECT COUNT(*) FROM users WHERE role='suporte' AND active=1")->fetchColumn()."\n";}catch(Throwable $e){fwrite(STDERR,'Verificação falhou: '.$e->getMessage()."\n");exit(1);}
