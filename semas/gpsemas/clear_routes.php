<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../semas/dist/auth/authGuard.php';
auth_guard();

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/rota_schema.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function clearRoutesJson(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    clearRoutesJson(500, ['status' => 'error', 'message' => 'Conexão indisponível.']);
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
gpsEnsureRouteSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    clearRoutesJson(405, ['status' => 'error', 'message' => 'Método não permitido.']);
}

$data = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($data)) {
    clearRoutesJson(422, ['status' => 'error', 'message' => 'Dados inválidos.']);
}

$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
$requestToken = (string) ($data['csrf_token'] ?? '');
if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
    clearRoutesJson(403, ['status' => 'error', 'message' => 'Token de segurança inválido.']);
}

$userRole = strtolower(trim((string) (
    $_SESSION['user_role']
    ?? $_SESSION['nivel_usuario']
    ?? $_SESSION['nivel']
    ?? ''
)));

if (!in_array($userRole, ['admin', 'superadmin', 'super_admin'], true)) {
    clearRoutesJson(403, [
        'status' => 'error',
        'message' => 'Somente administradores podem limpar todo o histórico.',
    ]);
}

try {
    $deleted = $pdo->exec('DELETE FROM rotas_gps');
    clearRoutesJson(200, [
        'status' => 'success',
        'deleted' => (int) $deleted,
    ]);
} catch (Throwable $exception) {
    error_log('[GPS ROTA SEMAS] Erro ao limpar rotas: ' . $exception->getMessage());
    clearRoutesJson(500, ['status' => 'error', 'message' => 'Não foi possível limpar as rotas.']);
}
