<?php
// Tenta reutilizar a conexão do sistema SEMAS principal
// Caminho relativo assumido: ../semas/dist/assets/conexao.php

$path = __DIR__ . '/../semas/dist/assets/conexao.php';

if (file_exists($path)) {
    require_once $path;
} else {
    // Fallback: Conexão local/standalone caso os arquivos do SEMAS não estejam presentes
    // Ajuste as credenciais conforme seu ambiente de produção/local
    date_default_timezone_set('America/Manaus'); // Ajustado para fuso do user
    $host = 'localhost';
    $dbname = 'u784961086_semas';
    $user = 'u784961086_semas'; // Em local pode ser 'root'
    $pass = 'OCEb8;Uy';         // Em local pode ser ''

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        // Retorna erro 500 para evitar que o script continue quebrando
        http_response_code(500);
        die("Erro na conexão com banco de dados: " . $e->getMessage());
    }
}

// Garantia que $pdo existe
if (!isset($pdo)) {
    http_response_code(500);
    die("Erro Crítico: Objeto de conexão PDO não foi inicializado.");
}
?>
