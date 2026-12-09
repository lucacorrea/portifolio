<?php

declare(strict_types=1);

require_once __DIR__ . '/api_auth.php';
gpsApiRequireLogin();
gpsApiRequireMethod('GET');

require_once __DIR__ . '/../semas/dist/assets/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'A conexão com o banco de dados não está disponível.'
    ));
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$queryLength = function_exists('mb_strlen')
    ? mb_strlen($query, 'UTF-8')
    : strlen($query);

if ($queryLength > 100) {
    gpsApiResponse(422, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'O termo pesquisado ultrapassou o limite permitido.'
    ));
}

try {
    $sql = "
        SELECT
            s.id AS solicitacao_id,
            s.solicitante_id,
            s.ajuda_tipo_id,
            s.resumo_caso AS resumo_solicitacao,
            s.data_solicitacao,
            DATE_FORMAT(s.data_solicitacao, '%d/%m/%Y %H:%i') AS data_solicitacao_formatada,
            s.status,
            s.created_by,
            s.origem,

            sol.nome,
            sol.cpf,
            sol.nis,
            sol.telefone,
            sol.bairro_id,
            sol.foto_path,
            sol.genero,
            sol.data_nascimento,
            DATE_FORMAT(sol.data_nascimento, '%d/%m/%Y') AS data_nascimento_formatada,
            sol.endereco,
            sol.numero,
            sol.complemento,
            sol.referencia,
            sol.trabalho,
            sol.renda_familiar,
            sol.total_moradores,
            sol.resumo_caso AS resumo_solicitante,
            sol.pcd,
            sol.bpc,
            sol.pbf,
            sol.beneficio_municipal,
            sol.beneficio_estadual,
            sol.beneficio_semas,

            b.nome AS bairro_nome,
            at.nome AS ajuda_tipo_nome
        FROM solicitacoes s
        INNER JOIN solicitantes sol
            ON sol.id = s.solicitante_id
        LEFT JOIN bairros b
            ON b.id = sol.bairro_id
        LEFT JOIN ajudas_tipos at
            ON at.id = s.ajuda_tipo_id
    ";

    $params = array();

    if ($query !== '') {
        $digits = preg_replace('/\D+/', '', $query);
        $likeText = '%' . $query . '%';
        $likeDigits = '%' . $digits . '%';

        $sql .= "
            WHERE (
                sol.nome LIKE :text_name
                OR CAST(s.id AS CHAR) LIKE :text_id
                OR COALESCE(sol.nis, '') LIKE :text_nis
                OR REPLACE(REPLACE(REPLACE(COALESCE(sol.cpf, ''), '.', ''), '-', ''), ' ', '') LIKE :digits_cpf
                OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(sol.telefone, ''), '(', ''), ')', ''), '-', ''), ' ', ''), '+', '') LIKE :digits_phone
                OR COALESCE(at.nome, '') LIKE :text_help
            )
        ";

        $params = array(
            ':text_name' => $likeText,
            ':text_id' => $likeText,
            ':text_nis' => $likeText,
            ':digits_cpf' => $digits !== '' ? $likeDigits : $likeText,
            ':digits_phone' => $digits !== '' ? $likeDigits : $likeText,
            ':text_help' => $likeText
        );
    }

    $sql .= "
        ORDER BY
            CASE
                WHEN LOWER(COALESCE(s.status, '')) = 'aberto' THEN 1
                WHEN LOWER(COALESCE(s.status, '')) LIKE '%andamento%' THEN 2
                WHEN LOWER(COALESCE(s.status, '')) LIKE '%pend%' THEN 3
                WHEN LOWER(COALESCE(s.status, '')) LIKE '%concl%' THEN 4
                WHEN LOWER(COALESCE(s.status, '')) LIKE '%cancel%' THEN 5
                ELSE 6
            END,
            s.data_solicitacao DESC,
            s.id DESC
        LIMIT 40
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    gpsApiResponse(200, array(
        'ok' => true,
        'status' => 'success',
        'data' => $rows,
        'total' => count($rows)
    ));
} catch (Throwable $exception) {
    error_log('[GPS SEMAS buscar_solicitacoes] ' . $exception->getMessage());

    gpsApiResponse(500, array(
        'ok' => false,
        'status' => 'error',
        'message' => 'Não foi possível consultar as solicitações.'
    ));
}
