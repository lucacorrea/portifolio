<?php

declare(strict_types=1);

// O módulo GPS usa exclusivamente o banco do ANEXO.
require_once __DIR__ . '/../dist/assets/conexao.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    gpsApiResponse(500, ['status' => 'error', 'message' => 'Conexão com o banco indisponível.']);
}
