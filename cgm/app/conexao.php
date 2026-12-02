<?php
declare(strict_types=1);

/** Fonte única de configuração, fora de public/. Sem .env ou seleção automática. */
function cgm_config_file(): string {
    return dirname(__DIR__) . '/config/conexao.php';
}
function cgm_config_array(): array {
    static $config = null;
    if ($config !== null) return $config;
    $config = [];
    $file = cgm_config_file();
    if (!is_file($file) || !is_readable($file)) return $config;
    try {
        $data = (static function (string $path): mixed { return require $path; })($file);
        if (!is_array($data)) throw new UnexpectedValueException('Formato inválido.');
        foreach (['DB_NAME','DB_USER','DB_PASS','DB_HOST','DB_PORT','APP_FORCE_HTTPS','APP_TIMEZONE','APP_ENV'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) $config[$key] = $data[$key];
        }
    } catch (Throwable $e) {
        error_log('[CGM360 CONFIG] config/conexao.php inválido.');
        $config = [];
    }
    return $config;
}
function cgm_config(string $name, string $fallback = ''): string {
    return cgm_config_array()[$name] ?? $fallback;
}
function cgm_validate_config(): void {
    foreach (['DB_NAME','DB_USER','DB_PASS'] as $key) {
        $value = cgm_config($key);
        if (trim($value) === '' || in_array($value, ['SEU_BANCO_CGM','SEU_USUARIO_CGM','SUA_SENHA_DO_BANCO'], true)) {
            throw new RuntimeException('Configuração do banco de dados incompleta: revise config/conexao.php.');
        }
    }
    $host = cgm_config('DB_HOST', 'localhost');
    $port = cgm_config('DB_PORT', '3306');
    if (!preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535 || preg_match('/[;\x00-\x1f]/', cgm_config('DB_NAME'))) {
        throw new RuntimeException('Configuração do banco de dados incompleta: host, porta ou nome inválido.');
    }
}
function cgm_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    cgm_validate_config();
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('Driver pdo_mysql não instalado.');
    $name = cgm_config('DB_NAME');
    $user = cgm_config('DB_USER');
    $pass = cgm_config('DB_PASS');
    $host = cgm_config('DB_HOST','localhost');
    $port = cgm_config('DB_PORT','3306');
    $connection = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $connection->exec("SET time_zone = '-04:00'");
    $pdo = $connection;
    return $pdo;
}
