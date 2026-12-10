<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/*
 * Evita que espaços, avisos ou HTML acidental quebrem a resposta JSON.
 * Os erros continuam sendo registrados no log do PHP.
 */
error_reporting(E_ALL);
@ini_set('display_errors', '0');

if (ob_get_level() === 0) {
    ob_start();
}

function gpsApiResponse($statusCode, array $payload)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code((int) $statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');

    $json = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json === false) {
        $json = '{"status":"error","message":"Falha ao gerar a resposta JSON."}';
    }

    echo $json;
    exit;
}

function gpsApiRequireLogin()
{
    $role = strtolower(trim((string) ($_SESSION['user_role'] ?? '')));
    $autorizado = strtolower(trim((string) ($_SESSION['autorizado'] ?? '')));
    $cpf = isset($_SESSION['cpf'])
        ? trim((string) $_SESSION['cpf'])
        : '';

    $nome = isset($_SESSION['user_nome'])
        ? trim((string) $_SESSION['user_nome'])
        : '';

    if (empty($_SESSION['user_id']) || $role === '' || $cpf === '' || $cpf === '000.000.000-00') {
        gpsApiResponse(401, array(
            'status' => 'error',
            'ok' => false,
            'code' => 'SESSION_EXPIRED',
            'message' => 'Sua sessão expirou. Entre novamente no sistema.',
            'login_url' => '/anexo/index.php',
            'return_url' => '/anexo/gpsemas/index.php'
        ));
    }

    // Mesma política do authGuard.php para páginas do GPS.
    if (!in_array($role, ['prefeito', 'secretario', 'admin'], true)
        || ($role === 'admin' && $autorizado !== 'sim')) {
        gpsApiResponse(403, ['status' => 'error', 'ok' => false, 'message' => 'Seu perfil não tem acesso ao GPS.']);
    }

    return array(
        'cpf' => $cpf,
        'nome' => $nome
    );
}

function gpsApiRequireMethod($method)
{
    $current = isset($_SERVER['REQUEST_METHOD'])
        ? strtoupper((string) $_SERVER['REQUEST_METHOD'])
        : '';

    if ($current !== strtoupper((string) $method)) {
        gpsApiResponse(405, array(
            'status' => 'error',
            'ok' => false,
            'message' => 'Método não permitido.'
        ));
    }
}

function gpsApiReadJson()
{
    $contentType = isset($_SERVER['CONTENT_TYPE'])
        ? strtolower((string) $_SERVER['CONTENT_TYPE'])
        : '';

    if (strpos($contentType, 'application/json') === false) {
        gpsApiResponse(415, array(
            'status' => 'error',
            'ok' => false,
            'message' => 'O endpoint aceita somente JSON.'
        ));
    }

    $raw = (string) file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        gpsApiResponse(422, array(
            'status' => 'error',
            'ok' => false,
            'message' => 'O JSON enviado é inválido.'
        ));
    }

    return $payload;
}

/* Compatibilidade com os endpoints anteriores. */
function gpsApiReadJsonBody()
{
    return gpsApiReadJson();
}

function gpsApiRequireCsrf(array $payload = array())
{
    $sessionToken = isset($_SESSION['gps_rota_csrf'])
        ? (string) $_SESSION['gps_rota_csrf']
        : '';

    $headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
        ? (string) $_SERVER['HTTP_X_CSRF_TOKEN']
        : '';

    $bodyToken = isset($payload['csrf_token'])
        ? (string) $payload['csrf_token']
        : '';

    $requestToken = $headerToken !== ''
        ? $headerToken
        : $bodyToken;

    if (
        $sessionToken === ''
        || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)
    ) {
        gpsApiResponse(419, array(
            'status' => 'error',
            'ok' => false,
            'message' => 'Token de segurança inválido. Atualize a página e tente novamente.'
        ));
    }
}

/* Identifica a conta local sem persistir CPF ou nome no navegador. */
function gpsPwaOwner(array $user): string
{
    return hash('sha256', (string) $_SESSION['user_id'] . ':' . (string) $user['cpf']);
}
