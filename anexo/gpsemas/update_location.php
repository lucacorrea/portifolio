<?php
require_once __DIR__ . '/api_auth.php';
$user = gpsApiRequireLogin();
gpsApiRequireMethod('POST');
$data = gpsApiReadJson();
gpsApiRequireCsrf($data);
require_once __DIR__ . '/conexao.php';

$cpf = $user['cpf'];
$nome = $user['nome'];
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
    error_log('[GPS update_location] ' . $e->getMessage());
    gpsApiResponse(500, ['status' => 'error', 'message' => 'Não foi possível atualizar a localização.']);
}
?>
