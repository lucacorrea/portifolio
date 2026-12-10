<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
gpsApiRequireLogin();
gpsApiRequireMethod('GET');

require_once __DIR__ . '/../anexo/dist/assets/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'A conexão com o banco não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

try {
    /*
     * Não traz rota_json na listagem para evitar transferir trajetos grandes.
     * O JSON completo é carregado somente ao abrir uma rota.
     */
    $stmt = $pdo->query(
        'SELECT
            id,
            cpf_responsavel,
            nome_responsavel,
            data_hora,
            distancia,
            duracao,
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
         ORDER BY data_hora DESC, id DESC'
    );

    gpsApiResponse(200, array(
        'status' => 'success',
        'data' => $stmt->fetchAll()
    ));
} catch (Throwable $exception) {
    error_log('[GPS SEMAS get_routes] ' . $exception->getMessage());

    gpsApiResponse(500, array(
        'status' => 'error',
        'message' => 'Não foi possível carregar as rotas salvas.'
    ));
}
