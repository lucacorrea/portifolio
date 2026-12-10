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
 * ============================================================ */
require_once __DIR__ . '/api_auth.php';
$user = gpsApiRequireLogin();
$cpfResponsavel = $user['cpf'];
$nomeResponsavel = $user['nome'];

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

// PWA: a chave de envio é estável durante tentativas e vinculada à conta.
$clientRouteId = isset($payload['client_route_id']) ? strtolower(trim((string) $payload['client_route_id'])) : null;
if ($clientRouteId !== null) {
    if (!preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12})$/D', $clientRouteId)) {
        gpsSaveResponse(422, ['status'=>'error','message'=>'Identificador da rota inválido.']);
    }
    if (!hash_equals(gpsPwaOwner($user), (string) ($payload['owner'] ?? ''))) {
        gpsSaveResponse(403, ['status'=>'error','message'=>'Entre com a conta que iniciou a rota.']);
    }
}
$finishedAt = date('Y-m-d H:i:s');
if ($clientRouteId !== null && isset($payload['finished_at']) && is_numeric($payload['finished_at'])) {
    $timestamp = (int) floor((float) $payload['finished_at'] / 1000);
    if ($timestamp >= 946684800 && $timestamp <= time() + 300) $finishedAt = date('Y-m-d H:i:s', $timestamp);
}

/* ============================================================
 * 5. CONEXÃO
 * Usa exatamente a mesma conexão do sistema SEMAS.
 * ============================================================ */
require_once __DIR__ . '/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsSaveResponse(500, array(
        'status' => 'error',
        'message' => 'A conexão com o banco não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

function gpsFindPwaRoute(PDO $pdo, string $id, string $cpf) {
    $stmt = $pdo->prepare('SELECT id FROM rotas_gps WHERE client_route_id = :key AND cpf_responsavel = :cpf LIMIT 1');
    $stmt->execute([':key'=>$id, ':cpf'=>$cpf]);
    return $stmt->fetchColumn();
}
if ($clientRouteId !== null) {
    try {
        $existingId = gpsFindPwaRoute($pdo, $clientRouteId, $cpfResponsavel);
        if ($existingId) gpsSaveResponse(200, ['status'=>'success','ok'=>true,'id'=>(int)$existingId,'replayed'=>true]);
    } catch (PDOException $e) {
        error_log('[GPS PWA schema] ' . $e->getMessage());
        gpsSaveResponse(503, ['status'=>'error','message'=>'Banco indisponível ou migração PWA pendente. A rota ficará armazenada no dispositivo.']);
    }
}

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

// A seleção original da fila permanece válida após expirar a sessão.
// A política de acesso é a mesma de selecionar_solicitacao_rota.php;
// a solicitação é consultada no banco novamente, sem confiar nos dados pessoais do cliente.
if ($clientRouteId !== null) {
    $sessionSolicitacaoId = $payloadSolicitacaoId;
}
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
            sol.cpf AS solicitante_cpf,
            sol.endereco, sol.numero, sol.complemento, sol.referencia,
            b.nome AS bairro_nome, at.nome AS ajuda_tipo_nome
         FROM solicitacoes s
         INNER JOIN solicitantes sol
            ON sol.id = s.solicitante_id
         LEFT JOIN bairros b ON b.id = sol.bairro_id
         LEFT JOIN ajudas_tipos at ON at.id = s.ajuda_tipo_id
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

    $ajudaNome = trim((string) $request['ajuda_tipo_nome']);
    if ($ajudaNome === '') $ajudaNome = $ajudaTipoId ? 'Tipo de ajuda #' . $ajudaTipoId : 'Não informado';
    $ajudaTipoNome = gpsSaveLimitText($ajudaNome, 255);
    $enderecoPartes = [];
    $logradouro = trim((string) $request['endereco']);
    $numero = trim((string) $request['numero']);
    if ($logradouro !== '') $enderecoPartes[] = $logradouro . ($numero !== '' ? ', ' . $numero : '');
    foreach (['bairro_nome','complemento'] as $campo) {
        if (trim((string) $request[$campo]) !== '') $enderecoPartes[] = trim((string) $request[$campo]);
    }
    if (trim((string) $request['referencia']) !== '') $enderecoPartes[] = 'Ref.: ' . trim((string) $request['referencia']);
    $enderecoDestino = gpsSaveLimitText(implode(' - ', $enderecoPartes), 500);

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

    $clientColumn = $clientRouteId !== null ? ', client_route_id' : '';
    $clientValue = $clientRouteId !== null ? ', :client_route_id' : '';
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
            status_solicitacao' . $clientColumn . '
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
            :status_solicitacao' . $clientValue . '
        )'
    );

    $insertParams = array(
        ':cpf_responsavel' => $cpfResponsavel,
        ':nome_responsavel' => $nomeResponsavel,
        ':data_hora' => $finishedAt,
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
    );
    if ($clientRouteId !== null) $insertParams[':client_route_id'] = $clientRouteId;
    $insert->execute($insertParams);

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
    if ((int) ($_SESSION['gps_rota_solicitacao_id'] ?? 0) === $sessionSolicitacaoId) unset(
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

    if ($clientRouteId !== null && (string) $exception->getCode() === '23000') {
        try {
            $existingId = gpsFindPwaRoute($pdo, $clientRouteId, $cpfResponsavel);
            if ($existingId) gpsSaveResponse(200, ['status'=>'success','ok'=>true,'id'=>(int)$existingId,'replayed'=>true]);
        } catch (Throwable $ignored) { /* retain original failure */ }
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