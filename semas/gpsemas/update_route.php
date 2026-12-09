<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
$user = gpsApiRequireLogin();
gpsApiRequireMethod('POST');

$payload = gpsApiReadJsonBody();
gpsApiRequireCsrf($payload);

require_once __DIR__ . '/../semas/dist/assets/conexao.php';
require_once __DIR__ . '/rota_schema.php';
require_once __DIR__ . '/rota_service.php';

date_default_timezone_set('America/Manaus');

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'A conexão com o banco de dados não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$routeId = filter_var(
    isset($payload['id']) ? $payload['id'] : null,
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

$distance = filter_var(
    isset($payload['distance']) ? $payload['distance'] : null,
    FILTER_VALIDATE_FLOAT
);

$duration = filter_var(
    isset($payload['duration']) ? $payload['duration'] : null,
    FILTER_VALIDATE_INT
);

if ($routeId === false) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => 'O ID da rota é inválido.'
    ));
}

if ($distance === false || $distance < 0 || !is_finite((float) $distance)) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => 'A distância recebida é inválida.'
    ));
}

if ($duration === false || $duration < 0) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => 'A duração recebida é inválida.'
    ));
}

try {
    $path = gpsRouteNormalizePath(
        isset($payload['path']) ? $payload['path'] : null
    );

    $routeJson = json_encode(
        $path,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($routeJson === false) {
        throw new RuntimeException('Não foi possível converter o trajeto.');
    }

    $stmt = $pdo->prepare(
        'UPDATE rotas_gps
            SET distancia = :distancia,
                duracao = :duracao,
                rota_json = :rota_json,
                updated_at = CURRENT_TIMESTAMP
          WHERE id = :id
            AND cpf_responsavel = :cpf_responsavel'
    );

    $stmt->execute(array(
        ':distancia' => (float) $distance,
        ':duracao' => (int) $duration,
        ':rota_json' => $routeJson,
        ':id' => (int) $routeId,
        ':cpf_responsavel' => (string) $user['cpf']
    ));

    $check = $pdo->prepare(
        'SELECT id
           FROM rotas_gps
          WHERE id = :id
            AND cpf_responsavel = :cpf
          LIMIT 1'
    );
    $check->execute(array(
        ':id' => (int) $routeId,
        ':cpf' => (string) $user['cpf']
    ));

    if (!$check->fetchColumn()) {
        gpsApiResponse(404, array(
            'status' => 'error',
            'message' => 'Rota não encontrada ou sem permissão.'
        ));
    }

    gpsApiResponse(200, array(
        'status' => 'success',
        'ok' => true,
        'id' => (int) $routeId,
        'action' => 'updated'
    ));
} catch (InvalidArgumentException $exception) {
    gpsApiResponse(422, array(
        'status' => 'error',
        'message' => $exception->getMessage()
    ));
} catch (Throwable $exception) {
    error_log('[GPS SEMAS update_route] ' . $exception->getMessage());

    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'Não foi possível atualizar a rota.'
    ));
}
