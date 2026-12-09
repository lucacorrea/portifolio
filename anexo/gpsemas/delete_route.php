<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
$user = gpsApiRequireLogin();
gpsApiRequireMethod('POST');

$payload = gpsApiReadJson();

require_once __DIR__ . '/../semas/dist/assets/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'A conexão com o banco não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$routeId = filter_var(
    isset($payload['id']) ? $payload['id'] : null,
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

if ($routeId === false) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => 'O ID da rota é inválido.'
    ));
}

$sessionToken = isset($_SESSION['csrf_token'])
    ? (string) $_SESSION['csrf_token']
    : '';

$requestToken = isset($payload['csrf_token'])
    ? (string) $payload['csrf_token']
    : '';

if (
    $sessionToken === ''
    || $requestToken === ''
    || !hash_equals($sessionToken, $requestToken)
) {
    gpsApiResponse(403, array(
        'status' => 'error',
        'message' => 'Token de segurança inválido.'
    ));
}

$userRole = strtolower(trim((string) (
    isset($_SESSION['user_role'])
        ? $_SESSION['user_role']
        : (isset($_SESSION['nivel_usuario'])
            ? $_SESSION['nivel_usuario']
            : (isset($_SESSION['nivel']) ? $_SESSION['nivel'] : ''))
)));

$isAdmin = in_array(
    $userRole,
    array('admin', 'superadmin', 'super_admin'),
    true
);

try {
    $check = $pdo->prepare(
        'SELECT cpf_responsavel
         FROM rotas_gps
         WHERE id = :id
         LIMIT 1'
    );

    $check->execute(array(':id' => (int) $routeId));
    $route = $check->fetch();

    if (!$route) {
        gpsApiResponse(404, array(
            'status' => 'error',
            'message' => 'Rota não encontrada.'
        ));
    }

    if (
        !$isAdmin
        && !hash_equals(
            (string) $route['cpf_responsavel'],
            (string) $user['cpf']
        )
    ) {
        gpsApiResponse(403, array(
            'status' => 'error',
            'message' => 'Você não tem permissão para excluir esta rota.'
        ));
    }

    $delete = $pdo->prepare(
        'DELETE FROM rotas_gps WHERE id = :id'
    );
    $delete->execute(array(':id' => (int) $routeId));

    gpsApiResponse(200, array(
        'status' => 'success'
    ));
} catch (Throwable $exception) {
    error_log('[GPS SEMAS delete_route] ' . $exception->getMessage());

    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'Não foi possível excluir a rota.'
    ));
}
