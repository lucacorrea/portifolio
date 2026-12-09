<?php

declare(strict_types=1);

/**
 * GPS ROTA SEMAS
 * Endpoint final para salvar a rota.
 *
 * Compatível com PHP 7.2.
 * Não depende de rota_schema.php nem de rota_service.php.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('America/Manaus');

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function gpsSaveResponse($statusCode, array $payload)
{
    http_response_code((int) $statusCode);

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

function gpsSaveLimitText($value, $maxLength)
{
    $value = trim((string) $value);

    if ($value === '') {
        return null;
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, (int) $maxLength, 'UTF-8');
    }

    return substr($value, 0, (int) $maxLength);
}

function gpsSaveNormalizePath($path)
{
    if (!is_array($path)) {
        gpsSaveResponse(422, array(
            'status' => 'error',
            'message' => 'O trajeto enviado é inválido.'
        ));
    }

    if (count($path) > 100000) {
        gpsSaveResponse(413, array(
            'status' => 'error',
            'message' => 'A rota possui pontos demais para ser salva.'
        ));
    }

    $normalized = array();

    foreach ($path as $point) {
        if (!is_array($point)) {
            continue;
        }

        $latValue = null;
        $lngValue = null;

        if (isset($point['lat'])) {
            $latValue = $point['lat'];
        } elseif (isset($point[0])) {
            $latValue = $point[0];
        }

        if (isset($point['lng'])) {
            $lngValue = $point['lng'];
        } elseif (isset($point['lon'])) {
            $lngValue = $point['lon'];
        } elseif (isset($point[1])) {
            $lngValue = $point[1];
        }

        if (!is_numeric($latValue) || !is_numeric($lngValue)) {
            continue;
        }

        $lat = (float) $latValue;
        $lng = (float) $lngValue;

        if (
            !is_finite($lat)
            || !is_finite($lng)
            || $lat < -90
            || $lat > 90
            || $lng < -180
            || $lng > 180
        ) {
            continue;
        }

        $normalized[] = array(
            'lat' => $lat,
            'lng' => $lng
        );
    }

    if (count($normalized) === 0) {
        gpsSaveResponse(422, array(
            'status' => 'error',
            'message' => 'Nenhum ponto GPS válido foi recebido.'
        ));
    }

    return $normalized;
}

/* ============================================================
 * 1. MÉTODO
 * ============================================================ */
$requestMethod = isset($_SERVER['REQUEST_METHOD'])
    ? strtoupper((string) $_SERVER['REQUEST_METHOD'])
    : '';

if ($requestMethod !== 'POST') {
    gpsSaveResponse(405, array(
        'status' => 'error',
        'message' => 'Método não permitido.'
    ));
}

/* ============================================================
 * 2. AUTENTICAÇÃO DA API
 * Não usa auth_guard(), pois ele pode redirecionar o fetch.
 * ============================================================ */
$cpfResponsavel = isset($_SESSION['cpf'])
    ? trim((string) $_SESSION['cpf'])
    : '';

$nomeResponsavel = isset($_SESSION['user_nome'])
    ? trim((string) $_SESSION['user_nome'])
    : '';

if ($cpfResponsavel === '' || $cpfResponsavel === '000.000.000-00') {
    gpsSaveResponse(401, array(
        'status' => 'error',
        'message' => 'Sua sessão expirou. Entre novamente no sistema.',
        'login_url' => '/semas/dist/index.php',
        'return_url' => '/gpsemas/index.php'
    ));
}

/* ============================================================
 * 3. JSON
 * ============================================================ */
$contentType = isset($_SERVER['CONTENT_TYPE'])
    ? strtolower((string) $_SERVER['CONTENT_TYPE'])
    : '';

if (strpos($contentType, 'application/json') === false) {
    gpsSaveResponse(415, array(
        'status' => 'error',
        'message' => 'O endpoint aceita somente JSON.'
    ));
}

$rawBody = (string) file_get_contents('php://input');
$payload = json_decode($rawBody, true);

if (!is_array($payload)) {
    gpsSaveResponse(422, array(
        'status' => 'error',
        'message' => 'O JSON enviado é inválido.'
    ));
}

/* ============================================================
 * 4. CSRF
 * ============================================================ */
$sessionCsrf = isset($_SESSION['gps_rota_csrf'])
    ? (string) $_SESSION['gps_rota_csrf']
    : '';

$headerCsrf = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
    ? (string) $_SERVER['HTTP_X_CSRF_TOKEN']
    : '';

$bodyCsrf = isset($payload['csrf_token'])
    ? (string) $payload['csrf_token']
    : '';

$requestCsrf = $headerCsrf !== '' ? $headerCsrf : $bodyCsrf;

if (
    $sessionCsrf === ''
    || $requestCsrf === ''
    || !hash_equals($sessionCsrf, $requestCsrf)
) {
    gpsSaveResponse(419, array(
        'status' => 'error',
        'message' => 'Token de segurança inválido. Atualize a página.'
    ));
}

/* ============================================================
 * 5. CONEXÃO
 * Usa exatamente a mesma conexão do sistema SEMAS.
 * ============================================================ */
require_once __DIR__ . '/../semas/dist/assets/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsSaveResponse(500, array(
        'status' => 'error',
        'message' => 'A conexão com o banco não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

/* ============================================================
 * 6. VALIDAÇÃO DOS DADOS DA ROTA
 * ============================================================ */
$distance = isset($payload['distance']) && is_numeric($payload['distance'])
    ? (float) $payload['distance']
    : -1;

$duration = isset($payload['duration']) && is_numeric($payload['duration'])
    ? (int) $payload['duration']
    : -1;

if ($distance < 0 || !is_finite($distance)) {
    gpsSaveResponse(422, array(
        'status' => 'error',
        'message' => 'A distância recebida é inválida.'
    ));
}

if ($duration < 0) {
    gpsSaveResponse(422, array(
        'status' => 'error',
        'message' => 'A duração recebida é inválida.'
    ));
}

$path = gpsSaveNormalizePath(
    isset($payload['path']) ? $payload['path'] : null
);

$routeJson = json_encode(
    $path,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

if ($routeJson === false) {
    gpsSaveResponse(422, array(
        'status' => 'error',
        'message' => 'Não foi possível converter o trajeto para JSON.'
    ));
}

/* ============================================================
 * 7. SOLICITAÇÃO SELECIONADA
 * O ID do POST precisa ser igual ao ID salvo na sessão.
 * ============================================================ */
$payloadSolicitacaoId = isset($payload['solicitacao_id'])
    && is_numeric($payload['solicitacao_id'])
        ? (int) $payload['solicitacao_id']
        : 0;

$sessionSolicitacaoId = isset($_SESSION['gps_rota_solicitacao_id'])
    && is_numeric($_SESSION['gps_rota_solicitacao_id'])
        ? (int) $_SESSION['gps_rota_solicitacao_id']
        : 0;

if ($sessionSolicitacaoId < 1) {
    gpsSaveResponse(422, array(
        'status' => 'error',
        'message' => 'Selecione uma solicitação antes de salvar a rota.'
    ));
}

if (
    $payloadSolicitacaoId > 0
    && $payloadSolicitacaoId !== $sessionSolicitacaoId
) {
    gpsSaveResponse(409, array(
        'status' => 'error',
        'message' => 'A solicitação enviada não corresponde à seleção atual.'
    ));
}

/* ============================================================
 * 8. CONFIRMA OS DADOS PRINCIPAIS NO BANCO
 * Consulta somente colunas essenciais e estáveis.
 * ============================================================ */
try {
    $requestStmt = $pdo->prepare(
        'SELECT
            s.id AS solicitacao_id,
            s.solicitante_id,
            s.ajuda_tipo_id,
            s.status AS solicitacao_status,
            sol.nome AS solicitante_nome,
            sol.cpf AS solicitante_cpf
         FROM solicitacoes s
         INNER JOIN solicitantes sol
            ON sol.id = s.solicitante_id
         WHERE s.id = :solicitacao_id
         LIMIT 1'
    );

    $requestStmt->execute(array(
        ':solicitacao_id' => $sessionSolicitacaoId
    ));

    $request = $requestStmt->fetch();

    if (!$request) {
        gpsSaveResponse(404, array(
            'status' => 'error',
            'message' => 'A solicitação selecionada não foi encontrada.'
        ));
    }

    $solicitanteId = (int) $request['solicitante_id'];
    $solicitanteNome = gpsSaveLimitText(
        $request['solicitante_nome'],
        255
    );
    $solicitanteCpf = gpsSaveLimitText(
        $request['solicitante_cpf'],
        20
    );

    $ajudaTipoId = !empty($request['ajuda_tipo_id'])
        ? (int) $request['ajuda_tipo_id']
        : null;

    $ajudaTipoNome = gpsSaveLimitText(
        isset($_SESSION['gps_rota_ajuda_tipo_nome'])
            ? $_SESSION['gps_rota_ajuda_tipo_nome']
            : '',
        255
    );

    $enderecoDestino = gpsSaveLimitText(
        isset($_SESSION['gps_rota_endereco_destino'])
            ? $_SESSION['gps_rota_endereco_destino']
            : '',
        500
    );

    $solicitacaoStatus = gpsSaveLimitText(
        $request['solicitacao_status'],
        50
    );

    $cpfResponsavel = gpsSaveLimitText($cpfResponsavel, 20);
    $nomeResponsavel = gpsSaveLimitText($nomeResponsavel, 255);

    /* ========================================================
     * 9. INSERT DIRETO
     * Não usa INFORMATION_SCHEMA, GET_LOCK ou migração automática.
     * ======================================================== */
    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO rotas_gps (
            cpf_responsavel,
            nome_responsavel,
            data_hora,
            distancia,
            duracao,
            rota_json,
            solicitacao_id,
            solicitante_id,
            solicitante_nome,
            solicitante_cpf,
            cpf_solicitante,
            nome_solicitante,
            ajuda_tipo_id,
            ajuda_tipo_nome,
            endereco_destino,
            solicitacao_status,
            endereco_solicitante,
            status_solicitacao
        ) VALUES (
            :cpf_responsavel,
            :nome_responsavel,
            :data_hora,
            :distancia,
            :duracao,
            :rota_json,
            :solicitacao_id,
            :solicitante_id,
            :solicitante_nome,
            :solicitante_cpf,
            :cpf_solicitante,
            :nome_solicitante,
            :ajuda_tipo_id,
            :ajuda_tipo_nome,
            :endereco_destino,
            :solicitacao_status,
            :endereco_solicitante,
            :status_solicitacao
        )'
    );

    $insert->execute(array(
        ':cpf_responsavel' => $cpfResponsavel,
        ':nome_responsavel' => $nomeResponsavel,
        ':data_hora' => date('Y-m-d H:i:s'),
        ':distancia' => $distance,
        ':duracao' => $duration,
        ':rota_json' => $routeJson,
        ':solicitacao_id' => $sessionSolicitacaoId,
        ':solicitante_id' => $solicitanteId,
        ':solicitante_nome' => $solicitanteNome,
        ':solicitante_cpf' => $solicitanteCpf,
        ':cpf_solicitante' => $solicitanteCpf,
        ':nome_solicitante' => $solicitanteNome,
        ':ajuda_tipo_id' => $ajudaTipoId,
        ':ajuda_tipo_nome' => $ajudaTipoNome,
        ':endereco_destino' => $enderecoDestino,
        ':solicitacao_status' => $solicitacaoStatus,
        ':endereco_solicitante' => $enderecoDestino,
        ':status_solicitacao' => $solicitacaoStatus
    ));

    $routeId = (int) $pdo->lastInsertId();

    if ($routeId < 1) {
        throw new RuntimeException(
            'A tabela rotas_gps não retornou um ID. Verifique o AUTO_INCREMENT.'
        );
    }

    $pdo->commit();

    /*
     * A rota atual terminou. Limpa somente o vínculo da rota da sessão,
     * permitindo que o index.php selecione e salve outra rota sem recarregar.
     */
    unset(
        $_SESSION['gps_rota_solicitacao_id'],
        $_SESSION['gps_rota_solicitante_id'],
        $_SESSION['gps_rota_solicitante_nome'],
        $_SESSION['gps_rota_solicitante_cpf'],
        $_SESSION['gps_rota_ajuda_tipo_id'],
        $_SESSION['gps_rota_ajuda_tipo_nome'],
        $_SESSION['gps_rota_endereco_destino'],
        $_SESSION['gps_rota_solicitacao_status'],
        $_SESSION['gps_rota_selecionada_em']
    );

    gpsSaveResponse(201, array(
        'status' => 'success',
        'ok' => true,
        'message' => 'Rota salva com sucesso.',
        'id' => $routeId,
        'data' => array(
            'solicitacao_id' => $sessionSolicitacaoId,
            'solicitante_id' => $solicitanteId,
            'solicitante_nome' => $solicitanteNome,
            'solicitante_cpf' => $solicitanteCpf,
            'ajuda_tipo_id' => $ajudaTipoId,
            'ajuda_tipo_nome' => $ajudaTipoNome,
            'endereco_destino' => $enderecoDestino,
            'status' => $solicitacaoStatus
        )
    ));
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $errorInfo = $exception->errorInfo;
    $sqlState = isset($errorInfo[0])
        ? (string) $errorInfo[0]
        : (string) $exception->getCode();

    $driverCode = isset($errorInfo[1])
        ? (string) $errorInfo[1]
        : '';

    $errorId = date('YmdHis')
        . '-'
        . substr(md5($exception->getMessage()), 0, 8);

    error_log(
        '[GPS SEMAS save_route][' . $errorId . '] '
        . $exception->getMessage()
    );

    gpsSaveResponse(500, array(
        'status' => 'error',
        'message' => 'Falha no banco ao salvar a rota.',
        'error_id' => $errorId,
        'sqlstate' => $sqlState,
        'driver_code' => $driverCode
    ));
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $errorId = date('YmdHis')
        . '-'
        . substr(md5($exception->getMessage()), 0, 8);

    error_log(
        '[GPS SEMAS save_route][' . $errorId . '] '
        . get_class($exception)
        . ': '
        . $exception->getMessage()
    );

    gpsSaveResponse(500, array(
        'status' => 'error',
        'message' => 'Não foi possível salvar a rota.',
        'error_id' => $errorId
    ));
}

?>