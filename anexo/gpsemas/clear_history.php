<?php
session_start();
header('Content-Type: application/json');

require_once 'conexao.php';

// Segurança: Apenas quem tem sessão válida pode limpar
if (empty($_SESSION['cpf'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Acesso negado.']);
    exit;
}

// Opcional: Adicionar verificação de role ADMIN se necessário
// Por padrão, deixarei aberto a qualquer usuário logado pois o pedido foi simplificar a auth
// Se quisermos restringir:
// if (($_SESSION['user_role'] ?? '') !== 'admin') { ... }

try {
    $pdo->exec("DELETE FROM rotas_gps");
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erro ao limpar: ' . $e->getMessage()]);
}
?>
