<?php

declare(strict_types=1);

function gpsRouteOnlyDigits($value)
{
    return preg_replace('/\D+/', '', (string) $value);
}

function gpsRouteLoadSolicitacao(PDO $pdo, $solicitacaoId)
{
    $stmt = $pdo->prepare(
        "SELECT
            s.id AS solicitacao_id,
            s.solicitante_id,
            s.ajuda_tipo_id,
            s.status AS solicitacao_status,
            sol.nome AS solicitante_nome,
            sol.cpf AS solicitante_cpf,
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
         LIMIT 1"
    );

    $stmt->execute(array(':solicitacao_id' => (int) $solicitacaoId));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new RuntimeException('A solicitação selecionada não foi encontrada.');
    }

    $ajudaNome = trim((string) $row['ajuda_tipo_nome']);

    if ($ajudaNome === '') {
        $ajudaNome = !empty($row['ajuda_tipo_id'])
            ? 'Tipo de ajuda #' . (int) $row['ajuda_tipo_id']
            : 'Não informado';
    }

    $addressParts = array();
    $street = trim((string) $row['endereco']);
    $number = trim((string) $row['numero']);
    $neighborhood = trim((string) $row['bairro_nome']);
    $complement = trim((string) $row['complemento']);
    $reference = trim((string) $row['referencia']);

    if ($street !== '') {
        $addressParts[] = $number !== ''
            ? $street . ', ' . $number
            : $street;
    }

    if ($neighborhood !== '') {
        $addressParts[] = $neighborhood;
    }

    if ($complement !== '') {
        $addressParts[] = $complement;
    }

    if ($reference !== '') {
        $addressParts[] = 'Ref.: ' . $reference;
    }

    $row['ajuda_tipo_nome'] = $ajudaNome;
    $row['endereco_destino'] = implode(' - ', $addressParts);

    return $row;
}

function gpsRouteNormalizePath($path)
{
    if (!is_array($path)) {
        throw new InvalidArgumentException('O trajeto da rota é inválido.');
    }

    if (count($path) > 100000) {
        throw new InvalidArgumentException('A rota possui pontos demais para ser salva.');
    }

    $normalized = array();

    foreach ($path as $point) {
        if (!is_array($point)) {
            continue;
        }

        $lat = isset($point['lat']) ? filter_var($point['lat'], FILTER_VALIDATE_FLOAT) : false;
        $lng = isset($point['lng']) ? filter_var($point['lng'], FILTER_VALIDATE_FLOAT) : false;

        if ($lat === false || $lng === false) {
            continue;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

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

    if (empty($normalized)) {
        throw new InvalidArgumentException(
            'Nenhum ponto GPS válido foi recebido. Aguarde o GPS localizar o aparelho.'
        );
    }

    return $normalized;
}

function gpsRouteBuildRecord(
    array $user,
    array $request,
    $distance,
    $duration,
    array $path
) {
    $routeJson = json_encode(
        $path,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($routeJson === false) {
        throw new RuntimeException('Não foi possível converter o trajeto para JSON.');
    }

    $requesterName = trim((string) $request['solicitante_nome']);
    $requesterCpf = trim((string) $request['solicitante_cpf']);
    $address = trim((string) $request['endereco_destino']);
    $requestStatus = trim((string) $request['solicitacao_status']);

    return array(
        'cpf_responsavel' => (string) $user['cpf'],
        'nome_responsavel' => trim((string) $user['nome']) !== ''
            ? trim((string) $user['nome'])
            : null,
        'data_hora' => date('Y-m-d H:i:s'),
        'distancia' => (float) $distance,
        'duracao' => (int) $duration,
        'rota_json' => $routeJson,

        'solicitacao_id' => (int) $request['solicitacao_id'],
        'solicitante_id' => (int) $request['solicitante_id'],

        'solicitante_nome' => $requesterName !== '' ? $requesterName : null,
        'nome_solicitante' => $requesterName !== '' ? $requesterName : null,

        'solicitante_cpf' => $requesterCpf !== '' ? $requesterCpf : null,
        'cpf_solicitante' => $requesterCpf !== '' ? $requesterCpf : null,

        'ajuda_tipo_id' => !empty($request['ajuda_tipo_id'])
            ? (int) $request['ajuda_tipo_id']
            : null,
        'ajuda_tipo_nome' => trim((string) $request['ajuda_tipo_nome']) !== ''
            ? trim((string) $request['ajuda_tipo_nome'])
            : null,

        'endereco_destino' => $address !== '' ? $address : null,
        'endereco_solicitante' => $address !== '' ? $address : null,

        'solicitacao_status' => $requestStatus !== '' ? $requestStatus : null,
        'status_solicitacao' => $requestStatus !== '' ? $requestStatus : null
    );
}

function gpsRouteStoreSelectionInSession(array $request)
{
    $_SESSION['gps_rota_solicitacao_id'] = (int) $request['solicitacao_id'];
    $_SESSION['gps_rota_solicitante_id'] = (int) $request['solicitante_id'];
    $_SESSION['gps_rota_solicitante_nome'] = (string) $request['solicitante_nome'];
    $_SESSION['gps_rota_solicitante_cpf'] = (string) $request['solicitante_cpf'];
    $_SESSION['gps_rota_ajuda_tipo_id'] = !empty($request['ajuda_tipo_id'])
        ? (int) $request['ajuda_tipo_id']
        : null;
    $_SESSION['gps_rota_ajuda_tipo_nome'] = (string) $request['ajuda_tipo_nome'];
    $_SESSION['gps_rota_endereco_destino'] = (string) $request['endereco_destino'];
    $_SESSION['gps_rota_solicitacao_status'] = (string) $request['solicitacao_status'];
    $_SESSION['gps_rota_selecionada_em'] = date('Y-m-d H:i:s');
}
