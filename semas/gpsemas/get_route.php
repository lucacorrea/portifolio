<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
gpsApiRequireLogin();
gpsApiRequireMethod('GET');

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
    isset($_GET['id']) ? $_GET['id'] : null,
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

if ($routeId === false) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => 'O ID da rota é inválido.'
    ));
}

try {
    $stmt = $pdo->prepare(
        'SELECT
            id,
            cpf_responsavel,
            nome_responsavel,
            data_hora,
            distancia,
            duracao,
            rota_json,
            solicitacao_id,
            solicitante_id,
            COALESCE(NULLIF(solicitante_nome, \'\'), nome_solicitante) AS solicitante_nome,
            COALESCE(NULLIF(solicitante_cpf, \'\'), cpf_solicitante) AS solicitante_cpf,
            ajuda_tipo_id,
            ajuda_tipo_nome,
            COALESCE(NULLIF(endereco_destino, \'\'), endereco_solicitante) AS endereco_destino,
            COALESCE(NULLIF(solicitacao_status, \'\'), status_solicitacao) AS solicitacao_status,
            created_at,
            updated_at
         FROM rotas_gps
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute(array(':id' => (int) $routeId));
    $route = $stmt->fetch();

    if (!$route) {
        gpsApiResponse(404, array(
            'status' => 'error',
            'message' => 'A rota salva não foi encontrada.'
        ));
    }

    $path = json_decode((string) $route['rota_json'], true);

    if (!is_array($path)) {
        $path = array();
    }

    unset($route['rota_json']);
    $route['path'] = $path;

    gpsApiResponse(200, array(
        'status' => 'success',
        'data' => $route
    ));
} catch (Throwable $exception) {
    error_log('[GPS SEMAS get_route] ' . $exception->getMessage());

    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'Não foi possível abrir a rota salva.'
    ));
}
