<?php
// Somente CLI. Não modifica o banco e não mostra credenciais.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/database.php';
require_once __DIR__.'/../app/core.php';
echo 'Projeto: '.prime_root().PHP_EOL;
echo 'Configuração esperada: '.prime_config_path().PHP_EOL;
echo 'Arquivo encontrado: '.(is_file(prime_config_path())?'SIM':'NÃO').PHP_EOL;
echo 'Leitura: '.(is_readable(prime_config_path())?'SIM':'NÃO').PHP_EOL;
echo 'PHP '.PHP_VERSION.PHP_EOL;
echo 'pdo_mysql: '.(class_exists('PDO')&&in_array('mysql',PDO::getAvailableDrivers(),true)?'OK':'AUSENTE').PHP_EOL;
echo 'Argon2id: '.(native_argon2id()||sodium_argon2id()?'OK':'AUSENTE').PHP_EOL;
echo 'Sodium: '.(function_exists('sodium_crypto_secretbox')?'OK':'AUSENTE (necessário para CPF)').PHP_EOL;
$stage='conexão';try{$pdo=prime_database();echo "Conexão: OK\n";$stage='configuração do MySQL';$pdo->exec("SET time_zone='-04:00'");$stage='verificação do banco';check_installation($pdo);echo "Estrutura SQL: OK\n";$u=one($pdo,"SELECT id,active FROM pb_users WHERE email=?",['suporte@primegest.local']);echo 'Suporte inicial: '.($u&&$u['active']?'ATIVO':'NÃO ENCONTRADO OU INATIVO').PHP_EOL;echo "Diagnóstico concluído (sem alterações no banco).\n";}catch(Throwable $e){$ref=log_failure($e,$stage);fwrite(STDERR,db_diagnostic($e,$stage,$ref).PHP_EOL);exit(1);}
