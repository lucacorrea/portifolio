<?php
declare(strict_types=1);
// Arquivo local.php opcional, fora do document root e fora do Git.
$local = is_file(__DIR__.'/local.php') ? require __DIR__.'/local.php' : [];
if (!is_array($local)) throw new RuntimeException('Configuração local inválida.');
$read = static function(string $key, string $default='') use ($local): string {
    $env = getenv($key);
    return $env !== false ? $env : (string)($local[$key] ?? $default);
};
return [
    'env'=>$read('APP_ENV','production'),
    'host'=>$read('DB_HOST','localhost'),
    'port'=>$read('DB_PORT','3306'),
    'name'=>$read('DB_NAME'),
    'user'=>$read('DB_USER'),
    'password'=>$read('DB_PASSWORD'),
    'timezone'=>$read('APP_TIMEZONE','America/Manaus'),
];
