<?php
session_start();
header('Content-Type: application/json');

require_once 'conexao.php';

// Endpoint para "Ping" e atualização de rota em tempo real
// Recebe um array de novos pontos para serem adicionados a uma rota existente,
// ou cria uma nova se não existir ID.

// Para simplificar, vamos assumir que o frontend envia os dados no mesmo formato do save_route.php
// Isso atua como um "Auto-Save" incremental.

if (empty($_SESSION['cpf'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sessão expirada.']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Sem dados.']);
    exit;
}

$cpf = $_SESSION['cpf'];
$nome = $_SESSION['user_nome'] ?? '—';
$dataHora = date('Y-m-d H:i:s');

// Parâmetros obrigatórios
$distancia = (float)($data['distance'] ?? 0);
$duracao = (int)($data['duration'] ?? 0);
$rotaJson = json_encode($data['path'] ?? []);

// ID da rota (se já começamos a gravar)
$routeId = isset($data['id']) ? (int)$data['id'] : null;

try {
    if ($routeId) {
        // UPDATE: Atualizar rota existente
        // Verifica se pertence ao usuário
        $check = $pdo->prepare("SELECT id FROM rotas_gps WHERE id = :id AND cpf_responsavel = :cpf");
        $check->execute([':id' => $routeId, ':cpf' => $cpf]);
        if (!$check->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Rota não encontrada ou sem permissão.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE rotas_gps SET distancia = :dist, duracao = :dur, rota_json = :rota WHERE id = :id");
        $stmt->execute([
            ':dist' => $distancia,
            ':dur' => $duracao,
            ':rota' => $rotaJson,
            ':id' => $routeId
        ]);

        echo json_encode(['status' => 'success', 'id' => $routeId, 'action' => 'updated']);
    } else {
        // INSERT: Criar nova (primeiro ping)
        $stmt = $pdo->prepare("INSERT INTO rotas_gps (cpf_responsavel, nome_responsavel, data_hora, distancia, duracao, rota_json) VALUES (:cpf, :nome, :dh, :dist, :dur, :rota)");
        $stmt->execute([
            ':cpf' => $cpf,
            ':nome' => $nome,
            ':dh' => $dataHora,
            ':dist' => $distancia,
            ':dur' => $duracao,
            ':rota' => $rotaJson
        ]);

        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId(), 'action' => 'created']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erro DB: ' . $e->getMessage()]);
}
?>
