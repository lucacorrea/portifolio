<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
gpsApiRequireLogin();
gpsApiRequireMethod('POST');

$payload = gpsApiReadJson();
gpsApiRequireCsrf($payload);

require_once __DIR__ . '/../semas/dist/assets/conexao.php';

date_default_timezone_set('America/Manaus');

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'A conexão com o banco de dados não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$solicitacaoId = filter_var(
    isset($payload['solicitacao_id'])
        ? $payload['solicitacao_id']
        : null,
    FILTER_VALIDATE_INT,
    array('options' => array('min_range' => 1))
);

if ($solicitacaoId === false) {
    gpsApiResponse(422, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'Selecione uma solicitação válida.'
    ));
}

try {
    $stmt = $pdo->prepare(
        'SELECT
            s.id AS solicitacao_id,
            s.solicitante_id,
            s.ajuda_tipo_id,
            s.status,
            sol.nome,
            sol.cpf,
            sol.endereco,
            sol.numero,
            sol.complemento,
            sol.referencia,
            b.nome AS bairro_nome,
            at.nome AS ajuda_tipo_nome
         FROM solicitacoes s
         INNER JOIN solicitantes sol
            ON sol.id = s.solicitante_id
         LEFT JOIN bairros b
            ON b.id = sol.bairro_id
         LEFT JOIN ajudas_tipos at
            ON at.id = s.ajuda_tipo_id
         WHERE s.id = :solicitacao_id
         LIMIT 1'
    );

    $stmt->execute(array(
        ':solicitacao_id' => (int) $solicitacaoId
    ));

    $request = $stmt->fetch();

    if (!$request) {
        gpsApiResponse(404, array(
            'ok' => false,
            'status' => 'error',
            'message' => 'A solicitação selecionada não foi encontrada.'
        ));
    }

    $ajudaNome = trim((string) $request['ajuda_tipo_nome']);

    if ($ajudaNome === '') {
        $ajudaNome = !empty($request['ajuda_tipo_id'])
            ? 'Tipo de ajuda #' . (int) $request['ajuda_tipo_id']
            : 'Não informado';
    }

    $enderecoPartes = array();
    $logradouro = trim((string) $request['endereco']);
    $numero = trim((string) $request['numero']);
    $bairro = trim((string) $request['bairro_nome']);
    $complemento = trim((string) $request['complemento']);
    $referencia = trim((string) $request['referencia']);

    if ($logradouro !== '') {
        $enderecoPartes[] = $numero !== ''
            ? $logradouro . ', ' . $numero
            : $logradouro;
    }

    if ($bairro !== '') {
        $enderecoPartes[] = $bairro;
    }

    if ($complemento !== '') {
        $enderecoPartes[] = $complemento;
    }

    if ($referencia !== '') {
        $enderecoPartes[] = 'Ref.: ' . $referencia;
    }

    $enderecoDestino = implode(' - ', $enderecoPartes);

    $_SESSION['gps_rota_solicitacao_id'] = (int) $request['solicitacao_id'];
    $_SESSION['gps_rota_solicitante_id'] = (int) $request['solicitante_id'];
    $_SESSION['gps_rota_solicitante_nome'] = (string) $request['nome'];
    $_SESSION['gps_rota_solicitante_cpf'] = (string) $request['cpf'];
    $_SESSION['gps_rota_ajuda_tipo_id'] = !empty($request['ajuda_tipo_id'])
        ? (int) $request['ajuda_tipo_id']
        : null;
    $_SESSION['gps_rota_ajuda_tipo_nome'] = $ajudaNome;
    $_SESSION['gps_rota_endereco_destino'] = $enderecoDestino;
    $_SESSION['gps_rota_solicitacao_status'] = (string) $request['status'];
    $_SESSION['gps_rota_selecionada_em'] = date('Y-m-d H:i:s');

    gpsApiResponse(200, array(
        'ok' => true,
        'status' => 'success',
        'data' => array(
            'solicitacao_id' => (int) $request['solicitacao_id'],
            'solicitante_id' => (int) $request['solicitante_id'],
            'nome' => (string) $request['nome'],
            'cpf' => (string) $request['cpf'],
            'ajuda_tipo_id' => !empty($request['ajuda_tipo_id'])
                ? (int) $request['ajuda_tipo_id']
                : null,
            'ajuda_tipo_nome' => $ajudaNome,
            'endereco_destino' => $enderecoDestino,
            'status' => (string) $request['status']
        )
    ));
} catch (PDOException $exception) {
    $errorInfo = $exception->errorInfo;

    error_log(
        '[GPS SEMAS selecionar_solicitacao] '
        . $exception->getMessage()
    );

    gpsApiResponse(500, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'Não foi possível preparar a solicitação para a rota.',
        'sqlstate' => isset($errorInfo[0]) ? (string) $errorInfo[0] : '',
        'driver_code' => isset($errorInfo[1]) ? (string) $errorInfo[1] : ''
    ));
} catch (Throwable $exception) {
    error_log(
        '[GPS SEMAS selecionar_solicitacao] '
        . get_class($exception)
        . ': '
        . $exception->getMessage()
    );

    gpsApiResponse(500, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'Não foi possível preparar a solicitação para a rota.'
    ));
}
